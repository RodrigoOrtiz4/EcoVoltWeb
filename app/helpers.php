<?php

declare(strict_types=1);

/**
 * Funciones cortas para las vistas. Todo texto que venga de usuarios o de la
 * API se imprime con e() para evitar XSS (RNF-S-003).
 */

use App\Http\Request;
use App\Support\Vista;
use App\Services\Csrf;

/** Escapa texto para HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interna de la web: url('/login') -> "/EcoVolt/web/login". */
function url(string $ruta = '/'): string
{
    $base = implode('/', array_map('rawurlencode', explode('/', Request::base())));
    return $base . '/' . ltrim($ruta, '/');
}

/** Recurso estático con versión para invalidar la caché al cambiar el archivo. */
function recurso(string $ruta): string
{
    $archivo = WEB_RAIZ . '/public/' . ltrim($ruta, '/');
    $version = is_file($archivo) ? (string) filemtime($archivo) : '1';
    return url($ruta) . '?v=' . $version;
}

/** Componente de resources/views/partials. */
function parcial(string $nombre, array $datos = []): string
{
    return Vista::parcial($nombre, $datos);
}

/** Campo oculto con el token CSRF para todo formulario POST. */
function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Nonce del Content-Security-Policy para los <script> en línea permitidos. */
function nonce(): string
{
    return $GLOBALS['ev_nonce'] ?? '';
}

/**
 * Fecha ISO UTC de la API mostrada en hora de México.
 *   fecha_local('2026-11-21T18:30:00Z')          -> "21 nov 2026"
 *   fecha_local('2026-11-21T18:30:00Z', true)    -> "21 nov 2026, 12:30"
 */
function fecha_local(?string $iso, bool $conHora = false): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }
    try {
        $fecha = (new DateTimeImmutable($iso))->setTimezone(
            new DateTimeZone(\App\Support\Config::texto('ZONA_HORARIA_LOCAL', 'America/Mexico_City'))
        );
    } catch (Exception) {
        return '—';
    }
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $texto = $fecha->format('j') . ' ' . $meses[(int) $fecha->format('n') - 1] . ' ' . $fecha->format('Y');
    return $conHora ? $texto . ', ' . $fecha->format('H:i') : $texto;
}

/** Iniciales para el avatar: "Laura Pruebas" -> "LP". */
function iniciales(string $nombre, string $apellido = ''): string
{
    $primera = static fn (string $t): string => mb_strtoupper(mb_substr(trim($t), 0, 1));
    return $primera($nombre) . $primera($apellido);
}

/** Texto del glosario único (lang/es/textos.php). */
function texto(string $grupo, string $clave): string
{
    static $textos = null;
    $textos ??= require WEB_RAIZ . '/lang/es/textos.php';
    return $textos[$grupo][$clave] ?? $clave;
}

/**
 * Número con formato de México: numero(1234.5, 1) -> "1,234.5". null -> "—".
 */
function numero(int|float|null $valor, int $decimales = 0): string
{
    return $valor === null ? '—' : number_format((float) $valor, $decimales, '.', ',');
}

/** Pesos: pesos(17035.2) -> "$17,035.20"; negativos con signo antes: "-$1,200.00". */
function pesos(int|float|null $valor, int $decimales = 2): string
{
    if ($valor === null) {
        return '—';
    }
    return ($valor < 0 ? '-' : '') . '$' . number_format(abs((float) $valor), $decimales, '.', ',');
}

/** Fecha corta de una fecha sin hora (AAAA-MM-DD): "20 oct 2026". */
function fecha_dia(?string $fecha): string
{
    if ($fecha === null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $fecha, $m)) {
        return '—';
    }
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    return (int) $m[3] . ' ' . $meses[(int) $m[2] - 1] . ' ' . $m[1];
}

/**
 * Fecha sin abreviaturas para documentos: fecha_larga('2026-10-01') -> "1 de octubre de 2026".
 * Con un ISO con hora y $conHora: "22 de noviembre de 2026, 18:30 horas" (hora local).
 */
function fecha_larga(?string $fecha, bool $conHora = false): string
{
    if ($fecha === null || $fecha === '') {
        return '—';
    }
    try {
        $zona = new DateTimeZone(\App\Support\Config::texto('ZONA_HORARIA_LOCAL', 'America/Mexico_City'));
        $f = strlen($fecha) === 10 ? new DateTimeImmutable($fecha, $zona) : (new DateTimeImmutable($fecha))->setTimezone($zona);
    } catch (Exception) {
        return '—';
    }
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $texto = $f->format('j') . ' de ' . $meses[(int) $f->format('n') - 1] . ' de ' . $f->format('Y');
    return $conHora ? $texto . ', ' . $f->format('H:i') . ' horas' : $texto;
}

/** Datos para JavaScript dentro de <script type="application/json"> (no se ejecuta; seguro con CSP). */
function json_pagina(mixed $datos): string
{
    return json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
