<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Recuperación de contraseña en 3 pasos con un código por correo. También es como una cuenta
 * creada con Google crea su primera contraseña.
 *
 *   /recuperar  ->  /recuperar/codigo  ->  /recuperar/nueva
 *
 * Lo intermedio (correo y código) vive en la sesión, nunca en la URL.
 */
final class RecuperacionController extends Controlador
{
    private const CLAVE = 'recuperacion';

    public function paso1(Request $request): Respuesta
    {
        return $this->vista('auth/recuperar', ['titulo' => 'Recuperar contraseña'], 'acceso');
    }

    /** Envía el código al correo. La API responde igual exista o no la cuenta. */
    public function enviarCorreo(Request $request): Respuesta
    {
        $correo = mb_strtolower(trim($request->entrada('correo')));
        $r = $this->api->post('/auth/codigo-recuperacion', ['correo' => $correo]);
        if (!$r->ok) {
            return $this->vista('auth/recuperar', [
                'titulo' => 'Recuperar contraseña',
                'viejo'  => ['correo' => $correo],
            ] + $this->erroresDe($r), 'acceso', 422);
        }
        Sesion::guardar(self::CLAVE, ['correo' => $correo, 'metodo' => 'codigo']);
        return $this->redirigir('/recuperar/codigo');
    }

    public function pasoCodigo(Request $request): Respuesta
    {
        $estado = $this->estado();
        if ($estado === null) {
            return $this->redirigir('/recuperar');
        }
        return $this->vistaCodigo($estado, []);
    }

    public function validarCodigo(Request $request): Respuesta
    {
        $estado = $this->estado();
        if ($estado === null) {
            return $this->redirigir('/recuperar');
        }
        $codigo = preg_replace('/\D/', '', $request->entrada('codigo')) ?? '';
        $r = $this->api->post('/auth/codigo-recuperacion/validar', ['correo' => $estado['correo'], 'codigo' => $codigo]);
        if (!$r->ok) {
            return $this->vistaCodigo($estado, $this->erroresDe($r), 422);
        }
        Sesion::guardar(self::CLAVE, ['correo' => $estado['correo'], 'metodo' => 'codigo', 'codigo' => $codigo]);
        return $this->redirigir('/recuperar/nueva');
    }

    public function reenviarCodigo(Request $request): Respuesta
    {
        $estado = $this->estado();
        if ($estado === null) {
            return $this->redirigir('/recuperar');
        }
        $r = $this->api->post('/auth/codigo-recuperacion', ['correo' => $estado['correo']]);
        Sesion::guardar(self::CLAVE, ['correo' => $estado['correo'], 'metodo' => 'codigo']);
        Sesion::flash($r->ok ? 'info' : 'danger', $r->ok ? 'Te enviamos un código nuevo. El anterior ya no sirve.' : (string) $r->mensaje);
        return $this->redirigir('/recuperar/codigo');
    }

    public function paso3(Request $request): Respuesta
    {
        $estado = $this->estado();
        if ($estado === null || empty($estado['codigo'])) {
            return $this->redirigir('/recuperar');
        }
        return $this->vista('auth/recuperar_nueva', ['titulo' => 'Nueva contraseña', 'recuperacion' => $estado], 'acceso');
    }

    public function guardarNueva(Request $request): Respuesta
    {
        $estado = $this->estado();
        if ($estado === null || empty($estado['codigo'])) {
            return $this->redirigir('/recuperar');
        }
        $nueva = ['contrasenaNueva' => $request->entrada('contrasenaNueva'), 'confirmacion' => $request->entrada('confirmacion')];

        $r = $this->api->post('/auth/codigo-recuperacion/restablecer', ['correo' => $estado['correo'], 'codigo' => $estado['codigo']] + $nueva);
        // El código venció o se gastó mientras escribía: se pide uno nuevo
        if (!$r->ok && isset($r->campos['codigo'])) {
            Sesion::guardar(self::CLAVE, ['correo' => $estado['correo'], 'metodo' => 'codigo']);
            Sesion::flash('amber', $r->campos['codigo'] . ' Pide un código nuevo.');
            return $this->redirigir('/recuperar/codigo');
        }
        if (!$r->ok) {
            return $this->vista('auth/recuperar_nueva', ['titulo' => 'Nueva contraseña', 'recuperacion' => $estado] + $this->erroresDe($r), 'acceso', 422);
        }
        Sesion::olvidar(self::CLAVE);
        Sesion::flash('success', '¡Contraseña restablecida! Ya puedes iniciar sesión.');
        return $this->redirigir('/login');
    }

    /** @return ?array{correo: string, metodo: string, codigo?: string} */
    private function estado(): ?array
    {
        $estado = Sesion::leer(self::CLAVE);
        return is_array($estado) && !empty($estado['correo']) ? $estado : null;
    }

    private function vistaCodigo(array $estado, array $datos, int $estado_http = 200): Respuesta
    {
        return $this->vista('auth/recuperar_codigo', $datos + ['titulo' => 'Escribe el código', 'recuperacion' => $estado], 'acceso', $estado_http);
    }
}
