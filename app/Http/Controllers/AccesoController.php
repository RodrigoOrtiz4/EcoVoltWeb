<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\ApiRespuesta;
use App\Services\GoogleOAuth;
use App\Services\Sesion;
use App\Support\Config;

/** Landing, inicio y cierre de sesión. El rol no se elige: se toma de la cuenta (Guía 2.6 a). */
final class AccesoController extends Controlador
{
    /** Página de presentación de EcoVolt (pública). Con sesión abierta ofrece ir al panel. */
    public function raiz(Request $request): Respuesta
    {
        return $this->vista('landing/inicio', [
            'titulo'        => 'Ahorro de energía para tu escuela',
            'conSesion'     => Sesion::autenticado(),
            'appMovil'      => self::appMovil(),
        ], 'landing');
    }

    /**
     * La app móvil para descargar desde la portada: el APK que esté en public/descargas/ecovolt.apk,
     * con su versión (APP_MOVIL_VERSION en .env), tamaño y fecha. Null si todavía no se publica.
     * En Railway el APK llega con el repositorio. Si en cambio está publicado en otro lado (por ejemplo,
     * un Release de GitHub), APP_MOVIL_URL apunta a él y entonces no se muestran tamaño ni fecha.
     *
     * @return array{url: string, version: string, tamano: string, fecha: string}|null
     */
    private static function appMovil(): ?array
    {
        $externa = Config::texto('APP_MOVIL_URL', '');
        if (str_starts_with($externa, 'https://')) {
            return ['url' => $externa, 'version' => Config::texto('APP_MOVIL_VERSION', ''), 'tamano' => '', 'fecha' => ''];
        }
        $archivo = WEB_RAIZ . '/public/descargas/ecovolt.apk';
        if (!is_file($archivo)) {
            return null;
        }
        $megas = filesize($archivo) / 1048576;
        return [
            'url'     => recurso('descargas/ecovolt.apk'),
            'version' => Config::texto('APP_MOVIL_VERSION', ''),
            'tamano'  => ($megas < 10 ? number_format($megas, 1) : (string) round($megas)) . ' MB',
            'fecha'   => fecha_larga(date('Y-m-d', (int) filemtime($archivo))),
        ];
    }

    public function formulario(Request $request): Respuesta
    {
        return $this->vistaLogin([]);
    }

    public function entrar(Request $request): Respuesta
    {
        $correo = trim($request->entrada('correo'));
        $datosVista = ['titulo' => 'Iniciar sesión', 'viejo' => ['correo' => $correo]];

        $r = $this->api->post('/auth/login', [
            'correo' => $correo,
            'contrasena'    => $request->entrada('contrasena'),
            'cliente'       => 'web',
        ]);
        if (!$r->ok) {
            return $this->vistaLogin($datosVista + $this->erroresDe($r), 422);
        }
        return $this->concluirEntrada($r, $datosVista);
    }

    /**
     * "Continuar con Google" (para=entrar), "Solicitar con Google" (para=solicitar) o
     * "Vincular cuenta de Google" desde el perfil (para=vincular).
     */
    public function google(Request $request): Respuesta
    {
        $para = in_array($request->consulta('para'), ['vincular', 'solicitar'], true) ? $request->consulta('para') : 'entrar';
        if ($para === 'vincular' && !Sesion::autenticado()) {
            return $this->redirigir('/login');
        }
        if ($para !== 'vincular' && Sesion::autenticado()) {
            return $this->redirigir('/inicio');
        }
        if (!GoogleOAuth::configurado()) {
            Sesion::flash('danger', 'El inicio de sesión con Google no está disponible.');
            return $this->redirigir(['vincular' => '/perfil', 'solicitar' => '/solicitar-cuenta'][$para] ?? '/login');
        }
        return Respuesta::externa(GoogleOAuth::iniciar($para));
    }

    /** Google regresa aquí con el código; la API verifica el ID token y abre (o vincula) la sesión. */
    public function googleRegreso(Request $request): Respuesta
    {
        $resultado = GoogleOAuth::terminar($request);
        $vincular = Sesion::autenticado();
        if (is_string($resultado)) {
            if ($vincular) {
                Sesion::flash('danger', $resultado);
                return $this->redirigir('/perfil');
            }
            return $this->vistaLogin(['alerta' => ['tipo' => 'danger', 'mensaje' => $resultado]], 400);
        }
        $solicitar = $resultado['para'] === 'solicitar';

        $cuerpo = ['idToken' => $resultado['idToken'], 'nonce' => $resultado['nonce']];
        if ($resultado['para'] === 'vincular' && $vincular) {
            $r = $this->api->post('/auth/google/vincular', $cuerpo);
            if ($r->ok) {
                Sesion::actualizarUsuario($r->datos['usuario']);
            }
            Sesion::flash($r->ok ? 'success' : 'danger', $r->ok ? (string) $r->datos['mensaje'] : (string) $r->mensaje);
            return $this->redirigir('/perfil');
        }
        if ($vincular) {
            return $this->redirigir('/inicio');
        }

        $r = $this->api->post('/auth/google', $cuerpo + ['cliente' => 'web']);
        // Solicitar cuenta: si la persona ya tiene una, simplemente entra; si no, llena el formulario
        if ($solicitar && $r->codigo === 'CUENTA_GOOGLE_NO_ENCONTRADA') {
            Sesion::guardar('registro_google', $cuerpo + GoogleOAuth::datosDe($resultado['idToken']) + ['creado' => time()]);
            return $this->redirigir('/solicitar-cuenta/google');
        }
        if (!$r->ok && $solicitar) {
            Sesion::flash($r->codigo === 'SOLICITUD_EN_REVISION' ? 'info' : 'danger', (string) $r->mensaje);
            return $this->redirigir('/solicitar-cuenta');
        }
        if (!$r->ok) {
            return $this->vistaLogin(['alerta' => ['tipo' => $r->codigo === 'CUENTA_GOOGLE_NO_ENCONTRADA' ? 'info' : 'danger', 'mensaje' => (string) $r->mensaje]], 422);
        }
        return $this->concluirEntrada($r, []);
    }

    /** Lo común a entrar con contraseña y con Google: rol permitido en la web y sesión. */
    private function concluirEntrada(ApiRespuesta $r, array $datosVista): Respuesta
    {
        // Alumnos y responsables de lectura trabajan en la app móvil.
        if (!in_array($r->datos['usuario']['rol'] ?? '', Sesion::ROLES_WEB, true)) {
            $this->cerrarTokenAjeno((string) $r->datos['token']);
            return $this->vistaLogin($datosVista + ['alerta' => [
                'tipo'    => 'info',
                'mensaje' => 'Tu cuenta es de ' . ($r->datos['usuario']['rolEtiqueta'] ?? 'la app móvil')
                    . '. Entra desde la app móvil de EcoVolt.',
            ]], 403);
        }

        Sesion::abrir($r->datos);
        // Siempre al inicio: la última sección visitada puede ser de otro rol.
        return $this->redirigir('/inicio');
    }

    public function salir(Request $request): Respuesta
    {
        $this->api->post('/auth/logout');
        Sesion::cerrar();
        Sesion::iniciar();
        Sesion::flash('success', 'Cerraste sesión. ¡Hasta pronto!');
        return $this->redirigir('/');
    }

    private function vistaLogin(array $datos, int $estado = 200): Respuesta
    {
        $datos += ['titulo' => 'Iniciar sesión', 'google' => GoogleOAuth::configurado()];
        return $this->vista('auth/login', $datos, 'acceso', $estado);
    }

    private function cerrarTokenAjeno(string $token): void
    {
        $_SESSION['token'] = $token;
        $this->api->post('/auth/logout');
        unset($_SESSION['token']);
    }
}
