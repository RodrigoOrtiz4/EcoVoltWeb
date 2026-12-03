<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Cursos del Docente (RF-033, RF-034; migración 010):
 *   /cursos                          lista de sus cursos
 *   /cursos/{id}                     datos, pasos del curso (evaluación y lecciones), avance y publicación
 *   /cursos/{id}/evaluacion          preguntas de la evaluación (inicial y final usan las mismas)
 *   /cursos/{id}/lecciones/{lid}     bloques de contenido y pregunta rápida de una lección
 *   /cursos/imagenes/{nombre}        imagen de un bloque (se pide a la API con el token de la sesión)
 * En la API las lecciones se llaman "sesiones". Si la API no responde, la página vuelve con
 * lo capturado (RF-038): no se pierde nada.
 */
final class CursosController extends Controlador
{
    private const TIPOS_IMAGEN = ['image/jpeg', 'image/png', 'image/webp'];

    // ------------------------------------------------------------------ cursos

    public function index(Request $request): Respuesta
    {
        return $this->vistaLista([]);
    }

    public function crear(Request $request): Respuesta
    {
        $datos = $request->soloEntradas(['titulo', 'descripcion']);
        $r = $this->api->post('/cursos', $datos);
        if (!$r->ok) {
            return $this->vistaLista($this->erroresDe($r) + ['modal' => 'modal-curso', 'viejo' => $datos], 422);
        }
        Sesion::flash('success', '¡Curso creado! Ahora escribe su evaluación y agrega sus lecciones.');
        return $this->redirigir('/cursos/' . $r->datos['curso']['id']);
    }

    public function ver(Request $request): Respuesta
    {
        return $this->vistaCurso($request->parametroEntero('id'), [], 200, $request->consulta('grupo'));
    }

    public function actualizar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $datos = $request->soloEntradas(['titulo', 'descripcion']);
        $r = $this->api->put("/cursos/{$id}", $datos);
        if (!$r->ok) {
            return $this->vistaCurso($id, $this->erroresDe($r) + ['viejo' => $datos, 'formulario' => 'datos'], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/cursos/{$id}");
    }

    public function eliminar(Request $request): Respuesta
    {
        $r = $this->api->delete('/cursos/' . $request->parametroEntero('id'));
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir($r->ok ? '/cursos' : '/cursos/' . $request->parametroEntero('id'));
    }

    public function publicar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $grupos = array_map('intval', $request->entradaLista('grupos'));
        $r = $this->api->post("/cursos/{$id}/publicar", ['grupos' => $grupos]);
        if (!$r->ok) {
            return $this->vistaCurso($id, $this->erroresDe($r) + ['viejo' => ['grupos' => $grupos], 'formulario' => 'publicar'], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/cursos/{$id}");
    }

    public function borrador(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->post("/cursos/{$id}/borrador");
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir("/cursos/{$id}");
    }

    // -------------------------------------------------------------- evaluación

    public function evaluacion(Request $request): Respuesta
    {
        return $this->vistaEvaluacion($request->parametroEntero('id'), []);
    }

    public function guardarPregunta(Request $request): Respuesta
    {
        [$id, $pid] = [$request->parametroEntero('id'), $request->parametroEntero('pid')];
        $datos = $this->datosPregunta($request);
        $r = $pid > 0 ? $this->api->put("/preguntas/{$pid}", $datos) : $this->api->post("/cursos/{$id}/evaluacion/preguntas", $datos);
        if (!$r->ok) {
            return $this->vistaEvaluacion($id, $this->erroresDe($r) + [
                'modal' => 'modal-pregunta', 'viejo' => $datos + ['correctaVf' => $request->entrada('correctaVf')], 'preguntaEditada' => $pid,
            ], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/cursos/{$id}/evaluacion#preguntas");
    }

    public function eliminarPregunta(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->delete('/preguntas/' . $request->parametroEntero('pid'));
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir("/cursos/{$id}/evaluacion#preguntas");
    }

    // ---------------------------------------------------------------- lecciones

    public function crearLeccion(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $datos = $request->soloEntradas(['titulo', 'resumen']);
        $r = $this->api->post("/cursos/{$id}/sesiones", $datos);
        if (!$r->ok) {
            return $this->vistaCurso($id, $this->erroresDe($r) + ['viejo' => $datos, 'modal' => 'modal-leccion'], 422);
        }
        Sesion::flash('success', '¡Lección agregada! Ahora escribe su contenido con bloques.');
        return $this->redirigir("/cursos/{$id}/lecciones/" . $r->datos['sesion']['id']);
    }

    public function leccion(Request $request): Respuesta
    {
        return $this->vistaLeccion($request->parametroEntero('id'), $request->parametroEntero('lid'), []);
    }

    /** Título, resumen y bloques (llegan en JSON desde el editor). */
    public function actualizarLeccion(Request $request): Respuesta
    {
        [$id, $lid] = [$request->parametroEntero('id'), $request->parametroEntero('lid')];
        $datos = $request->soloEntradas(['titulo', 'resumen', 'bloques']);
        $bloques = json_decode($datos['bloques'], true);
        $r = $this->api->put("/sesiones/{$lid}", ['titulo' => $datos['titulo'], 'resumen' => $datos['resumen'], 'bloques' => is_array($bloques) ? $bloques : []]);
        if (!$r->ok) {
            return $this->vistaLeccion($id, $lid, $this->erroresDe($r) + [
                'viejo' => ['titulo' => $datos['titulo'], 'resumen' => $datos['resumen'], 'bloques' => is_array($bloques) ? $bloques : []], 'formulario' => 'leccion',
            ], 422);
        }
        Sesion::flash('success', '¡Lección guardada!');
        return $this->redirigir("/cursos/{$id}/lecciones/{$lid}");
    }

    public function eliminarLeccion(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->delete('/sesiones/' . $request->parametroEntero('lid'));
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? 'Lección eliminada.' : $r->mensaje));
        return $this->redirigir("/cursos/{$id}");
    }

    public function moverLeccion(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->post('/sesiones/' . $request->parametroEntero('lid') . '/mover', ['direccion' => $request->entrada('direccion')]);
        if (!$r->ok) {
            Sesion::flash('danger', (string) $r->mensaje);
        }
        return $this->redirigir("/cursos/{$id}#sesiones");
    }

    public function guardarRepaso(Request $request): Respuesta
    {
        [$id, $lid] = [$request->parametroEntero('id'), $request->parametroEntero('lid')];
        $datos = $this->datosPregunta($request);
        $r = $this->api->put("/sesiones/{$lid}/repaso", $datos);
        if (!$r->ok) {
            return $this->vistaLeccion($id, $lid, $this->erroresDe($r) + [
                'modal' => 'modal-pregunta', 'viejo' => $datos + ['correctaVf' => $request->entrada('correctaVf')],
            ], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/cursos/{$id}/lecciones/{$lid}#repaso");
    }

    public function eliminarRepaso(Request $request): Respuesta
    {
        [$id, $lid] = [$request->parametroEntero('id'), $request->parametroEntero('lid')];
        $r = $this->api->delete("/sesiones/{$lid}/repaso");
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir("/cursos/{$id}/lecciones/{$lid}#repaso");
    }

    /** Con fetch desde el editor: la imagen ya viene comprimida por el navegador (base64). */
    public function subirImagen(Request $request): Respuesta
    {
        $r = $this->api->post('/sesiones/' . $request->parametroEntero('lid') . '/imagenes', ['imagenBase64' => $request->entrada('imagenBase64')]);
        if (!$r->ok) {
            $mensaje = $r->campos['imagenBase64'] ?? $r->mensaje;
            return Respuesta::json(['ok' => false, 'mensaje' => (string) $mensaje], $r->estado >= 400 ? $r->estado : 503);
        }
        return Respuesta::json(['ok' => true, 'imagen' => $r->datos['imagen'], 'url' => url('/cursos/imagenes/' . $r->datos['imagen'])]);
    }

    public function imagen(Request $request): Respuesta
    {
        $nombre = $request->parametro('archivo');
        $foto = preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nombre) === 1 ? $this->api->archivo('/lecciones/imagenes/' . $nombre) : null;
        $tipo = $foto === null ? '' : strtolower(trim(explode(';', $foto['tipo'])[0]));
        if ($foto === null || !in_array($tipo, self::TIPOS_IMAGEN, true)) {
            return Errores::pagina(404);
        }
        return Respuesta::imagen($foto['contenido'], $tipo);
    }

    // ---------------------------------------------------------------- privado

    /** @return array{enunciado: string, tipo: string, opciones: list<string>, correcta: string} */
    private function datosPregunta(Request $request): array
    {
        return [
            'enunciado' => $request->entrada('enunciado'),
            'tipo'      => $request->entrada('tipo'),
            'opciones'  => $request->entradaLista('opciones'),
            'correcta'  => $request->entrada('tipo') === 'verdadero_falso' ? $request->entrada('correctaVf') : $request->entrada('correcta'),
        ];
    }

    private function vistaLista(array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get('/cursos');
        return $this->vista('cursos/lista', $datos + [
            'titulo'    => 'Cursos',
            'claveMenu' => 'cursos',
            'cursos'    => $r->ok ? $r->datos : [],
            'alerta'    => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
        ], 'base', $estado);
    }

    /** @param string $grupo grupo elegido en "Avance de los alumnos" (vacío = el primero) */
    private function vistaCurso(int $id, array $datos, int $estado = 200, string $grupo = ''): Respuesta
    {
        $r = $this->api->get("/cursos/{$id}");
        if (!$r->ok) {
            return $r->estado === 0 ? $this->vistaLista(['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]], 503)
                : Errores::pagina($r->estado === 404 ? 404 : 500);
        }
        $grupos = $this->api->get('/grupos');
        $avance = null;
        if ($r->datos['estado'] === 'publicado' && $r->datos['grupos'] !== []) {
            $a = $this->api->get("/cursos/{$id}/avance", ['grupo' => ctype_digit($grupo) ? $grupo : null]);
            if (!$a->ok && $a->estado === 404) {
                $a = $this->api->get("/cursos/{$id}/avance");
            }
            $avance = $a->ok ? $a->datos : null;
        }
        return $this->vista('cursos/detalle', $datos + [
            'avanceCurso'   => $avance,
            'titulo'        => $r->datos['titulo'],
            'claveMenu'     => 'cursos',
            'curso'         => $r->datos,
            'misGrupos'     => $grupos->ok ? array_values(array_filter($grupos->datos, static fn (array $g): bool => $g['activo'])) : [],
            'formulario'    => null,
            'scriptsPagina' => ['js/curso.js'],
        ], 'base', $estado);
    }

    private function vistaEvaluacion(int $cursoId, array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get("/cursos/{$cursoId}/evaluacion");
        if (!$r->ok) {
            return Errores::pagina($r->estado === 0 ? 503 : 404);
        }
        return $this->vista('cursos/evaluacion', $datos + [
            'titulo'          => 'Evaluación · ' . $r->datos['curso']['titulo'],
            'claveMenu'       => 'cursos',
            'evaluacion'      => $r->datos,
            'preguntaEditada' => 0,
            'scriptsPagina'   => ['js/cursos.js'],
        ], 'base', $estado);
    }

    private function vistaLeccion(int $cursoId, int $leccionId, array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get("/sesiones/{$leccionId}");
        if (!$r->ok || (int) $r->datos['curso']['id'] !== $cursoId) {
            return Errores::pagina($r->estado === 0 ? 503 : 404);
        }
        return $this->vista('cursos/leccion', $datos + [
            'titulo'          => 'Lección ' . $r->datos['numero'] . ' · ' . $r->datos['curso']['titulo'],
            'claveMenu'       => 'cursos',
            'leccion'         => $r->datos,
            'formulario'      => null,
            'preguntaEditada' => 0,
            'scriptsPagina'   => ['js/cursos.js', 'js/leccion.js', 'js/lectura.js'],
        ], 'base', $estado);
    }
}
