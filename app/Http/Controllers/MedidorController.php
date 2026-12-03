<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;
use App\Support\Periodos;
use DateTimeImmutable;

/**
 * Medidor (Administrativo):
 *   /lecturas-medidor            lecturas de inicio y cierre, consumos de cada semana;
 *                                consulta por periodo y comparación con otro periodo
 *   /alertas                     alertas de consumo fantasma y excesivo; marcarlas como vistas
 *   /umbrales                    umbrales que disparan las alertas
 * Las lecturas las registra el Responsable de lectura desde la app móvil.
 */
final class MedidorController extends Controlador
{
    private const LECTURAS_POR_PAGINA = 10;
    private const ALERTAS_POR_PAGINA = 10;

    // ----------------------------------------------------------------- lecturas

    /**
     * Sin periodo: las últimas 8 semanas, como siempre. Con periodo (un bloque: mes, bimestre,
     * trimestre... o "desde"/"hasta"): tarjetas, gráficas e historial de ese periodo. Con
     * "compararDesde"/"compararHasta" (al final de la página) además se compara con otro periodo:
     * tabla de diferencias y gráfica semana por semana.
     */
    public function lecturas(Request $request): Respuesta
    {
        $periodos = Periodos::bloques();
        $desde = trim((string) $request->consulta('desde', ''));
        $hasta = trim((string) $request->consulta('hasta', ''));
        $clave = null;
        $fechas = null;
        if ($desde !== '' || $hasta !== '') {
            $fechas = ['desde' => $desde, 'hasta' => $hasta];
        } elseif (isset($periodos[$request->consulta('periodo')])) {
            $clave = (string) $request->consulta('periodo');
            $fechas = $periodos[$clave]['fechas'];
        }
        $cDesde = trim((string) $request->consulta('compararDesde', ''));
        $cHasta = trim((string) $request->consulta('compararHasta', ''));
        $comparar = $cDesde !== '' || $cHasta !== '' ? ['desde' => $cDesde, 'hasta' => $cHasta] : null;

        $errores = [];
        $consumos = $this->api->get('/consumos-semanales', $fechas ?? ['semanas' => 8]);
        if ($fechas !== null && $consumos->estado === 422) {
            $errores = $consumos->campos ?? [];
            $fechas = null;
            $clave = null;
            $consumos = $this->api->get('/consumos-semanales', ['semanas' => 8]);
        }
        $comparacion = null;
        if ($comparar !== null && $fechas === null && $errores === []) {
            $errores['compararDesde'] = 'Primero elige el periodo que quieres consultar.';
        } elseif ($comparar !== null && $fechas !== null) {
            $rc = $this->api->get('/consumos-semanales', $comparar);
            if ($rc->ok) {
                $comparacion = $rc->datos;
            } elseif ($rc->estado === 422) {
                foreach ($rc->campos ?? [] as $campo => $mensaje) {
                    $errores['comparar' . ucfirst($campo)] = $mensaje;
                }
            }
        }

        $filtros = ['tipo' => $request->consulta('tipo')];
        $pagina = max(1, (int) $request->consulta('pagina', '1'));
        $lista = $this->api->get('/lecturas-medidor', $filtros + ($fechas ?? []) + ['pagina' => $pagina, 'porPagina' => self::LECTURAS_POR_PAGINA]);
        $faltantes = $fechas === null ? $this->api->get('/lecturas-medidor/faltantes', ['semanas' => 8]) : null;

        $alerta = null;
        foreach ([$lista, $consumos, $faltantes] as $r) {
            if ($r !== null && !$r->ok) {
                $alerta = ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje];
                break;
            }
        }

        return $this->vista('medidor/lecturas', [
            'titulo'        => 'Lecturas semanales',
            'claveMenu'     => 'lecturas-medidor',
            'filtros'       => $filtros,
            'periodos'      => $periodos,
            'periodoActivo' => $clave,
            // Lo que se ve en los campos (aunque tenga errores) y lo que sí se consultó
            'campos'        => ['desde' => $fechas['desde'] ?? $desde, 'hasta' => $fechas['hasta'] ?? $hasta,
                                'compararDesde' => $cDesde, 'compararHasta' => $cHasta],
            'fechas'        => $fechas,
            'sugerencias'   => $fechas === null ? [] : Periodos::paraComparar($fechas),
            'errores'       => $errores,
            'hoy'           => self::hoy()->format('Y-m-d'),
            'resultado'     => $lista->ok ? $lista->datos : self::listaVacia(self::LECTURAS_POR_PAGINA),
            'consumos'      => $consumos->ok ? $consumos->datos : null,
            'comparacion'   => $comparacion,
            'estadoSemanas' => $faltantes !== null && $faltantes->ok ? $faltantes->datos : null,
            'alerta'        => $alerta,
            'scriptsPagina' => ['vendor/chartjs/chart.umd.min.js', 'js/medidor.js'],
        ], 'base', $errores !== [] ? 422 : 200);
    }

    // ------------------------------------------------------------------ alertas

    public function alertas(Request $request): Respuesta
    {
        return $this->vistaAlertas([]);
    }

    public function marcarVista(Request $request): Respuesta
    {
        $r = $this->api->put('/alertas/' . $request->parametroEntero('id'), ['estado' => 'vista']);
        if (!$r->ok) {
            Sesion::flash('danger', (string) $r->mensaje);
        }
        $this->olvidarAvisos();
        return $this->redirigir('/alertas' . self::consultaDe($request->entrada('volver')));
    }

    public function marcarTodasVistas(Request $request): Respuesta
    {
        $r = $this->api->post('/alertas/marcar-vistas');
        Sesion::flash($r->ok ? 'success' : 'danger', (string) ($r->ok ? $r->datos['mensaje'] : $r->mensaje));
        $this->olvidarAvisos();
        return $this->redirigir('/alertas');
    }

    // ----------------------------------------------------------------- umbrales

    public function umbrales(Request $request): Respuesta
    {
        $r = $this->api->get('/umbrales');
        return $this->vista('medidor/umbrales', [
            'titulo'    => 'Umbrales de alerta',
            'claveMenu' => 'umbrales',
            'umbrales'  => $r->ok ? $r->datos : null,
            'alerta'    => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
        ]);
    }

    public function guardarUmbrales(Request $request): Respuesta
    {
        $entrada = $request->soloEntradas(['fantasmaKwh', 'excesivoPct', 'semanasComparacion', 'semanasMinimas']);
        $r = $this->api->put('/umbrales', $entrada);
        if (!$r->ok) {
            $actual = $this->api->get('/umbrales');
            return $this->vista('medidor/umbrales', $this->erroresDe($r) + [
                'titulo'    => 'Umbrales de alerta',
                'claveMenu' => 'umbrales',
                'umbrales'  => $actual->ok ? $actual->datos : null,
                'viejo'     => $entrada,
            ], 'base', 422);
        }
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir('/umbrales');
    }

    // ---------------------------------------------------------------- privado

    private function vistaAlertas(array $datos, int $estado = 200): Respuesta
    {
        $filtros = ['tipo' => $this->request->consulta('tipo'), 'estado' => $this->request->consulta('estado')];
        $pagina = max(1, (int) $this->request->consulta('pagina', '1'));
        $lista = $this->api->get('/alertas', $filtros + ['pagina' => $pagina, 'porPagina' => self::ALERTAS_POR_PAGINA]);
        $resumen = $this->api->get('/alertas/resumen');

        return $this->vista('medidor/alertas', $datos + [
            'titulo'    => 'Alertas',
            'claveMenu' => 'alertas',
            'filtros'   => $filtros,
            'resultado' => $lista->ok ? $lista->datos : self::listaVacia(self::ALERTAS_POR_PAGINA),
            'nuevas'    => $resumen->ok ? (int) $resumen->datos['nuevas'] : 0,
            'alerta'    => $lista->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $lista->mensaje],
        ], 'base', $estado);
    }

    /** Conserva filtros y página al volver ("?tipo=fantasma&pagina=2"), solo con valores conocidos. */
    private static function consultaDe(?string $consulta): string
    {
        parse_str(ltrim((string) $consulta, '?'), $valores);
        $limpios = array_filter([
            'tipo'   => in_array($valores['tipo'] ?? '', ['fantasma', 'excesivo'], true) ? $valores['tipo'] : null,
            'estado' => in_array($valores['estado'] ?? '', ['nueva', 'vista'], true) ? $valores['estado'] : null,
            'pagina' => ctype_digit((string) ($valores['pagina'] ?? '')) ? $valores['pagina'] : null,
        ]);
        return $limpios === [] ? '' : '?' . http_build_query($limpios);
    }

    private static function hoy(): DateTimeImmutable
    {
        return Periodos::hoy();
    }

    private static function listaVacia(int $porPagina): array
    {
        return ['elementos' => [], 'pagina' => 1, 'porPagina' => $porPagina, 'total' => 0, 'totalPaginas' => 0];
    }
}
