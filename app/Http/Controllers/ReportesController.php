<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use App\Support\Periodos;
use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Reportes de desperdicio y fallas (Administrativo y Operativo; RF-022 y RF-023):
 *   /reportes                  lista con filtros por estatus y área (sin recargar)
 *   /reportes/estadisticas     cuántos hay, tiempos de atención, áreas, días y quién atiende, por periodo
 *   /reportes/{id}             detalle con foto, historial y cambio de estatus
 *   /reportes/{id}/foto        foto (se pide a la API con el token de la sesión)
 * Los reportes se envían desde la app móvil.
 */
final class ReportesController extends Controlador
{
    private const POR_PAGINA = 8;
    private const TIPOS_FOTO = ['image/jpeg', 'image/png', 'image/webp'];

    public function index(Request $request): Respuesta
    {
        $filtros = ['estatus' => $request->consulta('estatus'), 'area' => $request->consulta('area'), 'tipo' => $request->consulta('tipo')];
        $pagina = max(1, (int) $request->consulta('pagina', '1'));
        $lista = $this->api->get('/reportes', $filtros + ['pagina' => $pagina, 'porPagina' => self::POR_PAGINA]);
        $resumen = $this->api->get('/reportes/resumen');
        $areas = $this->api->get('/areas');

        return $this->vista('reportes/lista', [
            'titulo'    => 'Reportes',
            'claveMenu' => 'reportes',
            'filtros'   => $filtros,
            'resultado' => $lista->ok ? $lista->datos : ['elementos' => [], 'pagina' => 1, 'porPagina' => self::POR_PAGINA, 'total' => 0, 'totalPaginas' => 0],
            'resumen'   => $resumen->ok ? $resumen->datos : ['recibido' => 0, 'en_atencion' => 0, 'resuelto' => 0, 'descartado' => 0],
            'areas'     => $areas->ok ? array_column($areas->datos, 'nombre', 'id') : [],
            'alerta'    => $lista->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $lista->mensaje],
        ]);
    }

    /**
     * GET /reportes/estadisticas?periodo=mes|bimestre|trimestre|cuatrimestre|semestre|anio|todo
     *     o  ?desde=AAAA-MM-DD&hasta=AAAA-MM-DD
     * Sin parámetros o con un periodo desconocido: el último semestre.
     */
    public function estadisticas(Request $request): Respuesta
    {
        $periodos = self::periodos();
        $desde = trim((string) $request->consulta('desde', ''));
        $hasta = trim((string) $request->consulta('hasta', ''));
        $propio = $desde !== '' || $hasta !== '';
        $clave = $propio ? null : (isset($periodos[$request->consulta('periodo')]) ? (string) $request->consulta('periodo') : self::PERIODO_INICIAL);
        $fechas = $propio ? ['desde' => $desde, 'hasta' => $hasta] : $periodos[$clave]['fechas'];

        $r = $this->api->get('/reportes/estadisticas', $fechas);
        $datos = [
            'titulo'        => 'Estadísticas de reportes',
            'claveMenu'     => 'reportes',
            'periodos'      => $periodos,
            'periodoActivo' => $clave,
            'fechas'        => $fechas,
            'hoy'           => self::hoy()->format('Y-m-d'),
            'estadisticas'  => $r->ok ? $r->datos : null,
            'scriptsPagina' => ['vendor/chartjs/chart.umd.min.js', 'js/reportes.js'],
        ];
        $errores = $r->ok ? [] : ($r->campos ?? []);
        if (!$r->ok) {
            $datos += $errores !== [] ? ['errores' => $errores] : ['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]];
        }
        return $this->vista('reportes/estadisticas', $datos, 'base', $errores !== [] ? 422 : 200);
    }

    public function ver(Request $request): Respuesta
    {
        return $this->vistaDetalle($request->parametroEntero('id'), []);
    }

    public function cambiarEstatus(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $r = $this->api->put("/reportes/{$id}/estatus", [
            'estatus'    => $request->entrada('estatus'),
            'comentario' => $request->entrada('comentario'),
        ]);
        if (!$r->ok) {
            return $this->vistaDetalle($id, $this->erroresDe($r) + ['viejo' => ['comentario' => $request->entrada('comentario')]], 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        $this->olvidarAvisos();
        return $this->redirigir("/reportes/{$id}");
    }

    public function foto(Request $request): Respuesta
    {
        $foto = $this->api->archivo('/reportes/' . $request->parametroEntero('id') . '/foto');
        $tipo = $foto === null ? '' : strtolower(trim(explode(';', $foto['tipo'])[0]));
        if ($foto === null || !in_array($tipo, self::TIPOS_FOTO, true)) {
            return Errores::pagina(404);
        }
        return Respuesta::imagen($foto['contenido'], $tipo);
    }

    private const PERIODO_INICIAL = 'semestre';

    private static function hoy(): DateTimeImmutable
    {
        return Periodos::hoy();
    }

    /** Periodos rápidos: último mes, bimestre, trimestre, cuatrimestre, semestre y año, o todos. */
    private static function periodos(): array
    {
        return Periodos::bloques() + ['todo' => ['texto' => 'Todos', 'fechas' => []]];
    }

    private function vistaDetalle(int $id, array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get("/reportes/{$id}");
        if (!$r->ok) {
            return Errores::pagina($r->estado === 404 ? 404 : 500);
        }
        return $this->vista('reportes/detalle', $datos + [
            'titulo'    => 'Reporte #' . $id,
            'claveMenu' => 'reportes',
            'reporte'   => $r->datos,
        ], 'base', $estado);
    }
}
