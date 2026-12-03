<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Periodos para los filtros por fecha (Lecturas semanales y estadísticas de reportes).
 *
 * Los bloques cuentan hacia atrás desde hoy: el último mes, bimestre (2 meses),
 * trimestre (3), cuatrimestre (4), semestre (6) y año (12). Así cada opción dice
 * cuántos meses abarca.
 */
final class Periodos
{
    /** clave => [texto, meses] */
    private const BLOQUES = [
        'mes'          => ['Último mes', 1],
        'bimestre'     => ['Último bimestre', 2],
        'trimestre'    => ['Último trimestre', 3],
        'cuatrimestre' => ['Último cuatrimestre', 4],
        'semestre'     => ['Último semestre', 6],
        'anio'         => ['Último año', 12],
    ];

    public static function hoy(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone(Config::texto('ZONA_HORARIA_LOCAL', 'America/Mexico_City')));
    }

    /**
     * @return array<string, array{texto: string, meses: int, fechas: array{desde: string, hasta: string}}>
     *         p. ej. "trimestre" el 1/12 = del 2/9 al 1/12
     */
    public static function bloques(?DateTimeImmutable $hoy = null): array
    {
        $hoy ??= self::hoy();
        $bloques = [];
        foreach (self::BLOQUES as $clave => [$texto, $meses]) {
            $bloques[$clave] = [
                'texto'  => $texto,
                'meses'  => $meses,
                'fechas' => [
                    'desde' => $hoy->modify("-{$meses} months")->modify('+1 day')->format('Y-m-d'),
                    'hasta' => $hoy->format('Y-m-d'),
                ],
            ];
        }
        return $bloques;
    }

    /**
     * Bloques para comparar con un periodo: el inmediato anterior de la misma duración y el
     * mismo del año pasado.
     *
     * @param array{desde: string, hasta: string} $fechas
     * @return array<string, array{texto: string, fechas: array{desde: string, hasta: string}}>
     */
    public static function paraComparar(array $fechas): array
    {
        $desde = DateTimeImmutable::createFromFormat('!Y-m-d', $fechas['desde']);
        $hasta = DateTimeImmutable::createFromFormat('!Y-m-d', $fechas['hasta']);
        if ($desde === false || $hasta === false) {
            return [];
        }
        $dias = $desde->diff($hasta)->days + 1;
        return [
            'anterior' => ['texto' => 'Periodo anterior', 'fechas' => [
                'desde' => $desde->modify("-{$dias} days")->format('Y-m-d'), 'hasta' => $desde->modify('-1 day')->format('Y-m-d')]],
            'anio'     => ['texto' => 'Mismo periodo del año pasado', 'fechas' => [
                'desde' => $desde->modify('-1 year')->format('Y-m-d'), 'hasta' => $hasta->modify('-1 year')->format('Y-m-d')]],
        ];
    }
}
