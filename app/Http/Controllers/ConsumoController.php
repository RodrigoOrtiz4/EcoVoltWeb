<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;

/**
 * Consumo (solo Administrativo): lo que ya analizó la app de escritorio.
 *   /consumo/desglose-carga  consumo por área, vida útil y activos de mayor a menor consumo
 *   /consumo/recibos-cfe     consumo y monto de los últimos recibos CFE
 */
final class ConsumoController extends Controlador
{
    /** Activos por página en la tabla del desglose. */
    private const ACTIVOS_POR_PAGINA = 7;

    /** Áreas que muestra la gráfica (las de mayor consumo). */
    private const AREAS_EN_GRAFICA = 5;

    /** Recibos que muestran las gráficas (los más recientes). */
    private const RECIBOS_EN_GRAFICA = 6;

    public function desglose(Request $request): Respuesta
    {
        $r = $this->api->get('/desglose-carga');
        $datos = ['titulo' => 'Desglose de carga', 'claveMenu' => 'desglose', 'desglose' => null, 'scriptsPagina' => $this->scripts()];
        if (!$r->ok) {
            return $this->vista('consumo/desglose', $datos + ['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]]);
        }

        $desglose = $r->datos;
        $total = count($desglose['activos']);
        $totalPaginas = max(1, (int) ceil($total / self::ACTIVOS_POR_PAGINA));
        $pagina = min($totalPaginas, max(1, (int) $request->consulta('pagina', '1')));

        return $this->vista('consumo/desglose', [
            'desglose'      => $desglose,
            'areas'         => array_slice($desglose['areas'], 0, self::AREAS_EN_GRAFICA),
            'activos'       => array_slice($desglose['activos'], ($pagina - 1) * self::ACTIVOS_POR_PAGINA, self::ACTIVOS_POR_PAGINA),
            'paginacion'    => [
                'pagina' => $pagina, 'totalPaginas' => $totalPaginas, 'total' => $total,
                'porPagina' => self::ACTIVOS_POR_PAGINA, 'ruta' => '/consumo/desglose-carga', 'consulta' => [],
            ],
        ] + $datos);
    }

    public function recibos(Request $request): Respuesta
    {
        $r = $this->api->get('/lecturas-cfe');
        $datos = ['titulo' => 'Recibos CFE', 'claveMenu' => 'recibos', 'cfe' => null, 'scriptsPagina' => $this->scripts()];
        if (!$r->ok) {
            return $this->vista('consumo/recibos', $datos + ['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]]);
        }

        // La API los da del más reciente al más antiguo; la gráfica va en orden del tiempo.
        $recientes = array_reverse(array_slice($r->datos['lecturas'], 0, self::RECIBOS_EN_GRAFICA));
        $serie = array_map(static fn (array $l): array => [
            'etiqueta' => fecha_dia($l['fecha']),
            'tarifa'   => $l['tarifa'],
            'kwh'      => $l['consumoKwh'],
            'monto'    => $l['monto'],
        ], $recientes);

        return $this->vista('consumo/recibos', ['cfe' => $r->datos, 'serie' => $serie] + $datos);
    }

    /** @return list<string> Chart.js solo se carga en estas páginas. */
    private function scripts(): array
    {
        return ['vendor/chartjs/chart.umd.min.js', 'js/consumo.js'];
    }
}
