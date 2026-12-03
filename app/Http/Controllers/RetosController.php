<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Retos del Docente (migración 009):
 *   /retos                 sus retos (cada uno nuevo empieza en blanco)
 *   /retos/{id}            datos, fecha límite y publicación en grupos
 *   /retos/validar         envíos de sus alumnos: validar (uno, varios o todos) o rechazar
 *   /retos/envios/{id}/foto  foto de evidencia (se pide a la API con el token de la sesión)
 * Los puntos dependen del tipo (escuela 10, hogar 15) y se dan al validar.
 */
final class RetosController extends Controlador
{
    private const TIPOS_FOTO = ['image/jpeg', 'image/png', 'image/webp'];
    private const ESTADOS = ['por_validar' => 'Por validar', 'validado' => 'Validados', 'rechazado' => 'Rechazados'];
    private const ENVIOS_POR_PAGINA = 10;

    // ------------------------------------------------------------------ retos

    public function index(Request $request): Respuesta
    {
        return $this->vistaLista([]);
    }

    public function crear(Request $request): Respuesta
    {
        $datos = $this->datosReto($request);
        $r = $this->api->post('/retos', $datos);
        if (!$r->ok) {
            return $this->vistaLista($this->erroresDe($r) + ['modal' => 'modal-reto', 'viejo' => $datos], 422);
        }
        Sesion::flash('success', '¡Reto creado! Revisa sus datos y publícalo en tus grupos.');
        return $this->redirigir('/retos/' . $r->datos['reto']['id']);
    }

    public function ver(Request $request): Respuesta
    {
        return $this->vistaReto($request->parametroEntero('id'), []);
    }

    public function actualizar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $datos = $this->datosReto($request);
        $r = $this->api->put("/retos/{$id}", $datos);
        if (!$r->ok) {
            return $this->vistaReto($id, $this->erroresDe($r) + ['viejo' => $datos, 'formulario' => 'datos'], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/retos/{$id}");
    }

    public function fechaLimite(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $fecha = $request->entrada('fechaLimite');
        $r = $this->api->put("/retos/{$id}/fecha-limite", ['fechaLimite' => $fecha === '' ? null : $fecha]);
        if (!$r->ok) {
            return $this->vistaReto($id, $this->erroresDe($r) + ['viejo' => ['fechaLimite' => $fecha], 'formulario' => 'fecha'], 422);
        }
        Sesion::flash('success', $fecha === '' ? 'El reto ya no tiene fecha límite.' : (string) $r->datos['mensaje']);
        return $this->redirigir("/retos/{$id}");
    }

    public function eliminar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->delete("/retos/{$id}");
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir($r->ok ? '/retos' : "/retos/{$id}");
    }

    public function publicar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $grupos = array_map('intval', $request->entradaLista('grupos'));
        $r = $this->api->post("/retos/{$id}/publicar", ['grupos' => $grupos]);
        if (!$r->ok) {
            return $this->vistaReto($id, $this->erroresDe($r) + ['viejo' => ['grupos' => $grupos], 'formulario' => 'publicar'], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir("/retos/{$id}");
    }

    public function borrador(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->post("/retos/{$id}/borrador");
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        return $this->redirigir("/retos/{$id}");
    }

    // ------------------------------------------------------------------ envíos

    public function validar(Request $request): Respuesta
    {
        return $this->vistaValidar($this->filtros($request), [], 200, $this->pagina($request));
    }

    public function validarUno(Request $request): Respuesta
    {
        $r = $this->api->post('/envios-reto/' . $request->parametroEntero('id') . '/validar');
        return $this->volverAValidar($request, $r->ok, (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
    }

    public function rechazar(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $motivo = $request->entrada('motivo');
        $r = $this->api->post("/envios-reto/{$id}/rechazar", ['motivo' => $motivo]);
        if (!$r->ok && $r->campos !== []) {
            return $this->vistaValidar($this->filtros($request), $this->erroresDe($r) + [
                'modal' => 'modal-rechazo', 'viejo' => ['motivo' => $motivo, 'envio' => $id, 'quien' => $request->entrada('quien')],
            ], 422, $this->pagina($request));
        }
        return $this->volverAValidar($request, $r->ok, (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
    }

    /** "Validar todos" o "Validar seleccionados": llega una lista de ids separada por comas. */
    public function validarVarios(Request $request): Respuesta
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', $request->entrada('envios'))), static fn (int $i): bool => $i > 0));
        $r = $this->api->post('/envios-reto/validar', ['envios' => $ids]);
        return $this->volverAValidar($request, $r->ok, (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
    }

    public function foto(Request $request): Respuesta
    {
        $foto = $this->api->archivo('/envios-reto/' . $request->parametroEntero('id') . '/foto');
        $tipo = $foto === null ? '' : strtolower(trim(explode(';', $foto['tipo'])[0]));
        if ($foto === null || !in_array($tipo, self::TIPOS_FOTO, true)) {
            return Errores::pagina(404);
        }
        return Respuesta::imagen($foto['contenido'], $tipo);
    }

    // ------------------------------------------------------------------ vistas

    private function vistaLista(array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get('/retos');
        return $this->vista('retos/lista', $datos + [
            'titulo'        => 'Retos',
            'claveMenu'     => 'retos',
            'retos'         => $r->ok ? $r->datos['retos'] : [],
            'porValidar'    => $r->ok ? (int) $r->datos['porValidar'] : 0,
            'alerta'        => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
            'scriptsPagina' => ['js/retos.js'],
        ], 'base', $estado);
    }

    private function vistaReto(int $id, array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get("/retos/{$id}");
        if (!$r->ok) {
            return $r->estado === 0 ? $this->vistaLista(['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]], 503)
                : Errores::pagina($r->estado === 404 ? 404 : 500);
        }
        $grupos = $this->api->get('/grupos');
        return $this->vista('retos/detalle', $datos + [
            'titulo'        => $r->datos['titulo'],
            'claveMenu'     => 'retos',
            'reto'          => $r->datos,
            'misGrupos'     => $grupos->ok ? array_values(array_filter($grupos->datos, static fn (array $g): bool => $g['activo'])) : [],
            'formulario'    => null,
            'scriptsPagina' => ['js/retos.js'],
        ], 'base', $estado);
    }

    /**
     * La API devuelve todos los envíos del filtro. Los por validar se muestran todos juntos;
     * los validados y rechazados se parten aquí en páginas.
     *
     * @param array{estado: string, grupo: string, reto: string} $filtros
     */
    private function vistaValidar(array $filtros, array $datos, int $estado = 200, int $pagina = 1): Respuesta
    {
        $envios = $this->api->get('/envios-reto', $filtros);
        $todos = $envios->ok ? $envios->datos : [];
        $total = count($todos);
        // "Por validar" se ve completo (sin páginas); validados y rechazados van de 10 en 10.
        $porPagina = $filtros['estado'] === 'por_validar' ? max(1, $total) : self::ENVIOS_POR_PAGINA;
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min(max(1, $pagina), $totalPaginas);   // p. ej. al validar el último de la última página
        $retos = $this->api->get('/retos');
        $grupos = $this->api->get('/grupos');
        return $this->vista('retos/validar', $datos + [
            'titulo'        => 'Validar retos',
            'claveMenu'     => 'retos',
            'filtros'       => $filtros,
            'estados'       => self::ESTADOS,
            'envios'        => array_slice($todos, ($pagina - 1) * $porPagina, $porPagina),
            'pendientes'    => array_values(array_filter($todos, static fn (array $e): bool => $e['estado'] === 'por_validar')),
            'paginacion'    => [
                'pagina' => $pagina, 'totalPaginas' => $totalPaginas, 'total' => $total,
                'porPagina' => $porPagina, 'ruta' => '/retos/validar', 'consulta' => $filtros,
            ],
            'misRetos'      => $retos->ok ? array_values(array_filter($retos->datos['retos'], static fn (array $x): bool => $x['estado'] === 'publicado' || $x['validados'] + $x['porValidar'] + $x['rechazados'] > 0)) : [],
            'porValidar'    => $retos->ok ? (int) $retos->datos['porValidar'] : 0,
            'misGrupos'     => $grupos->ok ? $grupos->datos : [],
            'alerta'        => $envios->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $envios->mensaje],
            'scriptsPagina' => ['js/retos.js'],
        ], 'base', $estado);
    }

    // ------------------------------------------------------------------ apoyo

    /** @return array{titulo: string, descripcion: string, tipo: string, fechaLimite: ?string} */
    private function datosReto(Request $request): array
    {
        $datos = $request->soloEntradas(['titulo', 'descripcion', 'tipo', 'fechaLimite']);
        $datos['fechaLimite'] = ($datos['fechaLimite'] ?? '') === '' ? null : $datos['fechaLimite'];
        return $datos;
    }

    /** Filtros de la página de validación (de la dirección o de los campos ocultos de cada formulario). */
    private function filtros(Request $request): array
    {
        $tomar = static fn (string $c): string => $request->esPost() ? $request->entrada('f_' . $c) : $request->consulta($c);
        $estado = $tomar('estado');
        return [
            'estado' => isset(self::ESTADOS[$estado]) ? $estado : 'por_validar',
            'grupo'  => ctype_digit($tomar('grupo')) ? $tomar('grupo') : '',
            'reto'   => ctype_digit($tomar('reto')) ? $tomar('reto') : '',
        ];
    }

    /** Página de la lista de envíos (de la dirección o del campo oculto de cada formulario). */
    private function pagina(Request $request): int
    {
        $valor = $request->esPost() ? $request->entrada('f_pagina') : $request->consulta('pagina');
        return ctype_digit($valor) ? max(1, (int) $valor) : 1;
    }

    private function volverAValidar(Request $request, bool $ok, string $mensaje): Respuesta
    {
        Sesion::flash($ok ? 'success' : 'danger', $mensaje);
        $this->olvidarAvisos();
        $pagina = $this->pagina($request);
        $consulta = http_build_query(array_filter($this->filtros($request), static fn (string $v): bool => $v !== '') + ($pagina > 1 ? ['pagina' => $pagina] : []));
        return $this->redirigir('/retos/validar' . ($consulta !== '' ? '?' . $consulta : ''));
    }
}
