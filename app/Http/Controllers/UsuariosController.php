<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Administración de usuarios y bandeja de solicitudes (solo ADMINISTRATIVO).
 * El administrador atiende solicitudes y activa o desactiva cuentas. No crea cuentas (cada quien
 * la solicita), no edita los datos de otras personas ni restablece contraseñas.
 */
final class UsuariosController extends Controlador
{
    /** Roles que el administrador puede asignar al aceptar una solicitud (el alumno entra con código de grupo). */
    public const ROLES_ASIGNABLES = [
        'ADMINISTRATIVO'      => 'Administrativo',
        'OPERATIVO'           => 'Operativo',
        'DOCENTE'             => 'Docente',
        'RESPONSABLE_LECTURA' => 'Responsable de lectura',
    ];

    // ------------------------------------------------------------------ lista

    public function index(Request $request): Respuesta
    {
        return $this->vistaLista([]);
    }

    public function cambiarEstado(Request $request): Respuesta
    {
        $r = $this->api->put('/usuarios/' . $request->parametroEntero('id') . '/estado', ['estado' => $request->entrada('estado')]);
        Sesion::flash($r->ok ? 'success' : 'danger', $r->ok ? (string) $r->datos['mensaje'] : (string) $r->mensaje);
        return $this->redirigir('/usuarios');
    }

    // ------------------------------------------------------------ solicitudes

    public function solicitudes(Request $request): Respuesta
    {
        $r = $this->api->get('/usuarios', ['estado' => 'PENDIENTE', 'porPagina' => 100]);
        return $this->vista('usuarios/solicitudes', [
            'titulo'      => 'Solicitudes de cuenta',
            'claveMenu'   => 'solicitudes',
            'solicitudes' => $r->ok ? $r->datos['elementos'] : [],
            'roles'       => self::ROLES_ASIGNABLES,
            'alerta'      => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
        ]);
    }

    public function aceptar(Request $request): Respuesta
    {
        $r = $this->api->post('/usuarios/' . $request->parametroEntero('id') . '/aceptar', ['rol' => $request->entrada('rol')]);
        $this->contadoresMenu(true);
        $this->olvidarAvisos();
        Sesion::flash($r->ok ? 'success' : 'danger', $r->ok
            ? '¡Solicitud aceptada! ' . $r->datos['usuario']['nombre'] . ' ya puede iniciar sesión.'
            : (string) $r->mensaje);
        return $this->redirigir('/usuarios/solicitudes');
    }

    public function rechazar(Request $request): Respuesta
    {
        $r = $this->api->post('/usuarios/' . $request->parametroEntero('id') . '/rechazar');
        $this->contadoresMenu(true);
        $this->olvidarAvisos();
        Sesion::flash($r->ok ? 'info' : 'danger', $r->ok ? 'Solicitud rechazada.' : (string) $r->mensaje);
        return $this->redirigir('/usuarios/solicitudes');
    }

    // ---------------------------------------------------------------- vistas

    private function vistaLista(array $datos, int $estado = 200): Respuesta
    {
        $filtros = [
            'buscar' => $this->request->consulta('buscar'),
            'rol'    => $this->request->consulta('rol'),
            'estado' => $this->request->consulta('estado'),
        ];
        $pagina = max(1, (int) $this->request->consulta('pagina', '1'));
        $r = $this->api->get('/usuarios', $filtros + ['pagina' => $pagina, 'porPagina' => 15]);

        return $this->vista('usuarios/lista', $datos + [
            'titulo'      => 'Usuarios',
            'claveMenu'   => 'usuarios',
            'filtros'     => $filtros,
            'resultado'   => $r->ok ? $r->datos : ['elementos' => [], 'pagina' => 1, 'porPagina' => 15, 'total' => 0, 'totalPaginas' => 0],
            'alerta'      => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
            'roles'       => array_merge(self::ROLES_ASIGNABLES, ['ALUMNO' => 'Alumno']),
            'idPropio'    => (int) ($this->usuario()['id'] ?? 0),
        ], 'base', $estado);
    }
}
