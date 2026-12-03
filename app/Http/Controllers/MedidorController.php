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
 *                                un periodo y, si se quiere, comparado con otro
 *   /alertas                     alertas de consumo fantasma y excesivo; marcarlas como vistas
 *   /umbrales                    umbrales que disparan las alertas
 * Las lecturas las registra el Responsable de lectura desde la app móvil.
 */
final class MedidorController extends Controlador
{
    private const LECTURAS_POR_PAGINA = 10;
    private const ALERTAS_POR_PAGINA = 10;
    private const PERSONALIZADO = 'personalizado';
    /** Con qué se compara el periodo consultado (las fechas las da Periodos::paraComparar). */
    private const COMPARAR = ['' => 'Sin comparar', 'anterior' => 'Periodo anterior', 'anio' => 'Mismo periodo del año pasado'];

    // ----------------------------------------------------------------- lecturas

    /**
     * Arriba se elige el periodo en una sola lista: las últimas 8 semanas (lo normal), un bloque
     * (mes, bimestre, trimestre...) o "personalizado" con "desde"/"hasta". Junto a él, "comparar":
     * con el periodo anterior de la misma duración o con el mismo del año pasado. Al comparar,
     * las tarjetas muestran la diferencia y las gráficas ponen las semanas de los dos periodos
     * lado a lado (la semana 1 es la primera de cada uno).
     */
    public function lecturas(Request $request): Respuesta
    {
        $periodos = Periodos::bloques();
        $periodo = (string) $request->consulta('periodo', '');
        $desde = trim((string) $request->consulta('desde', ''));
        $hasta = trim((string) $request->consulta('hasta', ''));
        if ($periodo === '' && ($desde !== '' || $hasta !== '')) {
            $periodo = self::PERSONALIZADO;       // enlaces de antes, solo con fechas
        }
        if ($periodo !== self::PERSONALIZADO && !isset($periodos[$periodo])) {
            $periodo = '';
        }
        $comparar = (string) $request->consulta('comparar', '');
        if (!isset(self::COMPARAR[$comparar])) {
            $comparar = '';
        }
        $fechas = match (true) {
            $periodo === self::PERSONALIZADO => ['desde' => $desde, 'hasta' => $hasta],
            $periodo !== ''                  => $periodos[$periodo]['fechas'],
            default                          => null,
        };

        $errores = [];
        $consumos = $this->api->get('/consumos-semanales', $fechas ?? ['semanas' => 8]);
        if ($fechas !== null && $consumos->estado === 422) {
            $errores = $consumos->campos ?? [];
            $fechas = null;
            $consumos = $this->api->get('/consumos-semanales', ['semanas' => 8]);
        }

        // El periodo consultado en fechas (las 8 semanas van del lunes de la primera a hoy) y el de comparación
        $base = $fechas ?? ($consumos->ok ? self::rangoDe($consumos->datos['semanas'] ?? []) : null);
        $comparado = null;
        $comparacion = null;
        if ($comparar !== '' && $base !== null) {
            $comparado = Periodos::paraComparar($base)[$comparar]['fechas'] ?? null;
            $rc = $comparado !== null ? $this->api->get('/consumos-semanales', $comparado) : null;
            $comparacion = $rc !== null && $rc->ok ? $rc->datos : null;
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

        // Lo que se conserva en los enlaces (paginación, tipo de lectura)
        $consulta = array_filter([
            'periodo'  => $fechas !== null ? $periodo : '',
            'desde'    => $fechas !== null && $periodo === self::PERSONALIZADO ? $fechas['desde'] : '',
            'hasta'    => $fechas !== null && $periodo === self::PERSONALIZADO ? $fechas['hasta'] : '',
            'comparar' => $comparar,
        ], static fn (string $v): bool => $v !== '');

        return $this->vista('medidor/lecturas', [
            'titulo'        => 'Lecturas semanales',
            'claveMenu'     => 'lecturas-medidor',
            'filtros'       => $filtros,
            'periodos'      => $periodos,
            'periodo'       => $periodo,
            'comparar'      => $comparar,
            'opcionesComparar' => self::COMPARAR,
            'consulta'      => $consulta,
            // Lo que se ve en los campos (aunque tenga errores) y lo que sí se consultó
            'campos'        => ['desde' => $desde, 'hasta' => $hasta],
            'fechas'        => $fechas,
            'base'          => $base,
            'comparado'     => $comparado,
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

    /** Del lunes de la primera semana a hoy, para comparar las últimas 8 semanas. */
    private static function rangoDe(array $semanas): ?array
    {
        return $semanas === [] ? null : ['desde' => (string) $semanas[0]['semana'], 'hasta' => self::hoy()->format('Y-m-d')];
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
