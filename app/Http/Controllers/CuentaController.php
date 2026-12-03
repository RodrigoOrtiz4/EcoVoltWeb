<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\GoogleOAuth;
use App\Services\Sesion;

/**
 * Solicitud de cuenta del personal: queda PENDIENTE hasta que el administrador la acepte.
 * Se hace con correo y contraseña o con Google (sin contraseña; el correo es el de Google).
 */
final class CuentaController extends Controlador
{
    public const ROLES_SOLICITABLES = [
        'DOCENTE'             => 'Docente',
        'OPERATIVO'           => 'Operativo',
        'RESPONSABLE_LECTURA' => 'Responsable de lectura',
    ];

    private const CAMPOS_SOLICITUD = [
        'nombre', 'apellido', 'correo', 'telefono', 'rol', 'claveInstitucion',
    ];

    public function formularioSolicitud(Request $request): Respuesta
    {
        return $this->vistaSolicitud([]);
    }

    public function solicitar(Request $request): Respuesta
    {
        $datos = $request->soloEntradas([...self::CAMPOS_SOLICITUD, 'contrasena', 'confirmacion']);
        $r = $this->api->post('/cuentas/solicitudes', $datos);
        if (!$r->ok) {
            return $this->vistaSolicitud(['viejo' => $request->soloEntradas(self::CAMPOS_SOLICITUD)] + $this->erroresDe($r), 422);
        }

        return $this->solicitudLista($r->datos['usuario']);
    }

    public function solicitudEnviada(Request $request): Respuesta
    {
        $solicitud = Sesion::leer('solicitud_enviada');
        if (!is_array($solicitud)) {
            return $this->redirigir('/login');
        }
        Sesion::olvidar('solicitud_enviada');
        return $this->vista('auth/solicitud_enviada', ['titulo' => '¡Solicitud enviada!', 'solicitud' => $solicitud], 'acceso');
    }

    /** Paso 2 de "Solicitar con Google": los datos que Google no da (teléfono, rol y clave). */
    public function formularioGoogle(Request $request): Respuesta
    {
        $registro = $this->registroGoogle();
        if ($registro === null) {
            return $this->redirigir('/solicitar-cuenta');
        }
        return $this->vistaSolicitudGoogle($registro, ['viejo' => ['nombre' => $registro['nombre'], 'apellido' => $registro['apellido']]]);
    }

    public function solicitarConGoogle(Request $request): Respuesta
    {
        $registro = $this->registroGoogle();
        if ($registro === null) {
            Sesion::flash('amber', 'Pasó demasiado tiempo desde que elegiste tu cuenta de Google. Vuelve a elegirla.');
            return $this->redirigir('/solicitar-cuenta');
        }
        $datos = $request->soloEntradas(['nombre', 'apellido', 'telefono', 'rol', 'claveInstitucion']);
        if (self::nombreDeGoogle($registro)) {
            // No se editan: son los de Google (la API también los toma del comprobante)
            $datos = ['nombre' => $registro['nombre'], 'apellido' => $registro['apellido']] + $datos;
        }
        $r = $this->api->post('/cuentas/google/solicitudes', $datos + ['idToken' => $registro['idToken'], 'nonce' => $registro['nonce']]);
        if (!$r->ok) {
            if (in_array($r->codigo, ['GOOGLE_TOKEN_INVALIDO', 'CUENTA_EXISTENTE', 'SOLICITUD_EN_REVISION', 'SOLICITUD_RECHAZADA'], true)) {
                Sesion::olvidar('registro_google');
                Sesion::flash($r->codigo === 'GOOGLE_TOKEN_INVALIDO' ? 'amber' : 'info', $r->codigo === 'GOOGLE_TOKEN_INVALIDO'
                    ? 'Pasó demasiado tiempo desde que elegiste tu cuenta de Google. Vuelve a elegirla.' : (string) $r->mensaje);
                return $this->redirigir($r->codigo === 'CUENTA_EXISTENTE' ? '/login' : '/solicitar-cuenta');
            }
            return $this->vistaSolicitudGoogle($registro, ['viejo' => $datos] + $this->erroresDe($r), 422);
        }
        Sesion::olvidar('registro_google');
        return $this->solicitudLista($r->datos['usuario']);
    }

    /** @return ?array{idToken: string, nonce: string, correo: string, nombre: string, apellido: string} */
    private function registroGoogle(): ?array
    {
        $registro = Sesion::leer('registro_google');
        // El ID token de Google dura una hora
        return is_array($registro) && time() - (int) $registro['creado'] < 3000 ? $registro : null;
    }

    private function solicitudLista(array $usuario): Respuesta
    {
        Sesion::guardar('solicitud_enviada', [
            'nombre'      => $usuario['nombre'] . ' ' . $usuario['apellido'],
            'correo'      => $usuario['correo'],
            'rol'         => $usuario['rolEtiqueta'],
            'institucion' => $usuario['institucion']['nombre'],
            'conGoogle'   => !($usuario['tieneContrasena'] ?? true),
        ]);
        return $this->redirigir('/solicitud-enviada');
    }

    /** Google dio nombre y apellido: se usan esos y no se pueden editar. */
    private static function nombreDeGoogle(array $registro): bool
    {
        return trim((string) ($registro['nombre'] ?? '')) !== '' && trim((string) ($registro['apellido'] ?? '')) !== '';
    }

    private function vistaSolicitudGoogle(array $registro, array $datos, int $estado = 200): Respuesta
    {
        $datos += ['titulo' => 'Solicitar cuenta con Google', 'roles' => self::ROLES_SOLICITABLES, 'formularioAncho' => true, 'correo' => $registro['correo'],
                   'nombreDeGoogle' => self::nombreDeGoogle($registro)];
        return $this->vista('auth/solicitar_google', $datos, 'acceso', $estado);
    }

    private function vistaSolicitud(array $datos, int $estado = 200): Respuesta
    {
        $datos += ['titulo' => 'Solicitar cuenta', 'roles' => self::ROLES_SOLICITABLES, 'formularioAncho' => true, 'google' => GoogleOAuth::configurado()];
        return $this->vista('auth/solicitar', $datos, 'acceso', $estado);
    }
}
