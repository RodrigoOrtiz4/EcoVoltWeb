<?php

declare(strict_types=1);

namespace App\Services;

/** Protección contra envíos de formularios desde otros sitios (token por sesión). */
final class Csrf
{
    private function __construct()
    {
    }

    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            self::regenerar();
        }
        return $_SESSION['csrf'];
    }

    public static function regenerar(): void
    {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function valido(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
