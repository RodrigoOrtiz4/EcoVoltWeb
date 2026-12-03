<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/** Lee .env (CLAVE=valor). Igual que el de la API, pero independiente. */
final class Config
{
    /** @var array<string, string> */
    private static array $valores = [];

    private function __construct()
    {
    }

    public static function cargar(string $rutaEnv): void
    {
        if (!is_file($rutaEnv)) {
            throw new RuntimeException("No se encontró el archivo de configuración: {$rutaEnv}.");
        }
        foreach (file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = array_map('trim', explode('=', $linea, 2));
            if (strlen($valor) >= 2 && ($valor[0] === '"' || $valor[0] === "'") && $valor[-1] === $valor[0]) {
                $valor = substr($valor, 1, -1);
            }
            self::$valores[$clave] = $valor;
        }
    }

    public static function texto(string $clave, ?string $porDefecto = null): string
    {
        if (array_key_exists($clave, self::$valores)) {
            return self::$valores[$clave];
        }
        if ($porDefecto === null) {
            throw new RuntimeException("Falta la clave de configuración {$clave} en web/.env.");
        }
        return $porDefecto;
    }

    public static function entero(string $clave, int $porDefecto): int
    {
        return (int) self::texto($clave, (string) $porDefecto);
    }

    public static function esDesarrollo(): bool
    {
        return self::texto('APP_ENTORNO', 'produccion') === 'desarrollo';
    }
}
