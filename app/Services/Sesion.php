<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Http\Request;

/**
 * Sesión del navegador. Guarda el token de la API (nunca llega al navegador:
 * vive en el servidor), los datos del usuario y los mensajes "flash".
 */
final class Sesion
{
    /** Roles que usan la app web (los demás usan la app móvil). */
    public const ROLES_WEB = ['ADMINISTRATIVO', 'OPERATIVO', 'DOCENTE'];

    private function __construct()
    {
    }

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $ruta = implode('/', array_map('rawurlencode', explode('/', Request::base()))) . '/';
        session_name('ECOVOLTWEB');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $ruta,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        // Cierre por inactividad.
        $limite = Config::entero('SESION_MINUTOS_INACTIVIDAD', 60) * 60;
        $ultima = $_SESSION['ultima_actividad'] ?? null;
        if (self::autenticado() && is_int($ultima) && time() - $ultima > $limite) {
            self::cerrar();
            session_start();
            self::flash('info', texto('mensaje', 'sesion_expirada'));
        }
        $_SESSION['ultima_actividad'] = time();
    }

    /** @param array{token: string, expiraEn: string, usuario: array} $sesionApi */
    public static function abrir(array $sesionApi): void
    {
        session_regenerate_id(true);
        $_SESSION['token'] = $sesionApi['token'];
        $_SESSION['usuario'] = $sesionApi['usuario'];
        Csrf::regenerar();
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600] + array_intersect_key($p, array_flip(['path', 'domain', 'secure', 'httponly', 'samesite'])));
        }
        session_destroy();
    }

    public static function autenticado(): bool
    {
        return isset($_SESSION['token'], $_SESSION['usuario']);
    }

    public static function token(): ?string
    {
        return $_SESSION['token'] ?? null;
    }

    /** @return array<string, mixed>|null */
    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function rol(): ?string
    {
        return $_SESSION['usuario']['rol'] ?? null;
    }

    /** @param array<string, mixed> $usuario */
    public static function actualizarUsuario(array $usuario): void
    {
        $_SESSION['usuario'] = $usuario;
    }

    // --------------------------------------------------- datos temporales de flujos

    public static function guardar(string $clave, mixed $valor): void
    {
        $_SESSION['tmp'][$clave] = $valor;
    }

    public static function leer(string $clave): mixed
    {
        return $_SESSION['tmp'][$clave] ?? null;
    }

    public static function olvidar(string $clave): void
    {
        unset($_SESSION['tmp'][$clave]);
    }

    // --------------------------------------------------------------------- flash

    /** @param 'success'|'danger'|'info'|'amber' $tipo */
    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    /** @return list<array{tipo: string, mensaje: string}> */
    public static function tomarFlash(): array
    {
        $mensajes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $mensajes;
    }
}
