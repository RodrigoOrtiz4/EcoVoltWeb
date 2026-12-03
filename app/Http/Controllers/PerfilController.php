<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\GoogleOAuth;
use App\Services\Sesion;

/**
 * Perfil propio: datos personales, cuenta de Google y cambio de contraseña.
 * Las cuentas creadas con Google no tienen contraseña: la crean con un código por correo.
 * Cada tarjeta tiene su propio formulario; los errores se muestran solo en la suya.
 */
final class PerfilController extends Controlador
{
    public function ver(Request $request): Respuesta
    {
        $r = $this->api->get('/auth/yo');
        if ($r->ok) {
            Sesion::actualizarUsuario($r->datos['usuario']);
        }
        return $this->vistaPerfil([]);
    }

    public function guardarDatos(Request $request): Respuesta
    {
        $datos = $request->soloEntradas(['nombre', 'apellido', 'telefono']);
        $r = $this->api->put('/perfil', $datos);
        if (!$r->ok) {
            return $this->vistaPerfil(['formulario' => 'datos', 'viejo' => $datos] + $this->erroresDe($r), 422);
        }
        Sesion::actualizarUsuario($r->datos['usuario']);
        Sesion::flash('success', '¡Datos guardados correctamente!');
        return $this->redirigir('/perfil');
    }

    public function cambiarContrasena(Request $request): Respuesta
    {
        $r = $this->api->post('/auth/cambiar-contrasena', $request->soloEntradas(['contrasenaActual', 'contrasenaNueva', 'confirmacion']));
        if (!$r->ok) {
            return $this->vistaPerfil(['formulario' => 'contrasena'] + $this->erroresDe($r), 422);
        }
        Sesion::flash('success', '¡Contraseña actualizada! Cerramos tus otras sesiones abiertas.');
        return $this->redirigir('/perfil');
    }

    public function desvincularGoogle(Request $request): Respuesta
    {
        $r = $this->api->delete('/auth/google/vincular');
        if ($r->ok) {
            Sesion::actualizarUsuario($r->datos['usuario']);
        }
        Sesion::flash($r->ok ? 'success' : 'danger', $r->ok ? (string) $r->datos['mensaje'] : (string) $r->mensaje);
        return $this->redirigir('/perfil');
    }

    private function vistaPerfil(array $datos, int $estado = 200): Respuesta
    {
        return $this->vista('perfil/perfil', $datos + [
            'titulo'     => 'Mi perfil',
            'usuario'    => $this->usuario(),
            'formulario' => null,
            'google'     => GoogleOAuth::configurado(),
        ], 'base', $estado);
    }
}
