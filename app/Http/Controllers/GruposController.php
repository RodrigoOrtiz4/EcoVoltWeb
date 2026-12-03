<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Grupos del Docente:
 *   /grupos                     tarjetas con código de acceso, alumnos y estado
 *   /grupos/{id}                alumnos del grupo (quitar del grupo)
 * Los alumnos entran desde la app móvil con el código del grupo.
 */
final class GruposController extends Controlador
{
    public function index(Request $request): Respuesta
    {
        return $this->vistaLista([]);
    }

    public function crear(Request $request): Respuesta
    {
        $datos = $request->soloEntradas(['nombre', 'grado']);
        $r = $this->api->post('/grupos', $datos);
        if (!$r->ok) {
            return $this->vistaLista($this->erroresDe($r) + ['modal' => 'modal-grupo', 'viejo' => $datos, 'modalAccion' => url('/grupos')], 422);
        }
        Sesion::flash('success', '¡Grupo creado! Comparte el código ' . $r->datos['grupo']['codigo'] . ' con tus alumnos.');
        return $this->redirigir('/grupos');
    }

    public function actualizar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $datos = $request->soloEntradas(['nombre', 'grado']);
        $r = $this->api->put("/grupos/{$id}", $datos);
        if (!$r->ok) {
            return $this->vistaLista($this->erroresDe($r) + ['modal' => 'modal-grupo', 'viejo' => $datos, 'modalAccion' => url("/grupos/{$id}/editar")], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir('/grupos');
    }

    public function activo(Request $request): Respuesta
    {
        $r = $this->api->put('/grupos/' . $request->parametroEntero('id') . '/activo', ['activo' => $request->entrada('activo') === 'si']);
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir('/grupos');
    }

    public function codigo(Request $request): Respuesta
    {
        $r = $this->api->post('/grupos/' . $request->parametroEntero('id') . '/codigo');
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir('/grupos');
    }

    public function ver(Request $request): Respuesta
    {
        return $this->vistaGrupo($request->parametroEntero('id'), []);
    }

    public function quitarAlumno(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->delete("/grupos/{$id}/alumnos/" . $request->parametroEntero('alumnoId'));
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir("/grupos/{$id}");
    }

    private function vistaLista(array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get('/grupos');
        return $this->vista('grupos/lista', $datos + [
            'titulo'      => 'Grupos',
            'claveMenu'   => 'grupos',
            'grupos'      => $r->ok ? $r->datos : [],
            'alerta'      => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
            'modalAccion' => url('/grupos'),
        ], 'base', $estado);
    }

    private function vistaGrupo(int $id, array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get("/grupos/{$id}");
        if (!$r->ok) {
            return Errores::pagina($r->estado === 404 ? 404 : 500);
        }
        return $this->vista('grupos/detalle', $datos + [
            'titulo'      => 'Grupo ' . $r->datos['nombre'],
            'claveMenu'   => 'grupos',
            'grupo'       => $r->datos,
        ], 'base', $estado);
    }
}
