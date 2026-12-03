<?php

declare(strict_types=1);

/**
 * Punto de entrada único de la app web de EcoVolt.
 */

use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;
use App\Http\Router;
use App\Http\SesionExpirada;
use App\Services\Sesion;

ini_set('display_errors', '0');

require dirname(__DIR__) . '/bootstrap/app.php';

set_error_handler(static function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

// Encabezados de seguridad. Los scripts en línea solo corren con este nonce.
$GLOBALS['ev_nonce'] = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$GLOBALS['ev_nonce']}'; "
    . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; "
    . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

try {
    Sesion::iniciar();
    $request = Request::desdeGlobales();
    $router = new Router();
    (require WEB_RAIZ . '/routes/web.php')($router);
    $respuesta = $router->despachar($request);
} catch (SesionExpirada) {
    Sesion::cerrar();
    Sesion::iniciar();
    Sesion::flash('info', texto('mensaje', 'sesion_expirada'));
    $respuesta = Respuesta::redirigir('/login');
} catch (Throwable $e) {
    error_log(sprintf('[EcoVolt Web] %s: %s en %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
    try {
        $respuesta = Errores::pagina(500, $e::class . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    } catch (Throwable) {
        http_response_code(500);
        exit('Ocurrió un error inesperado. Intenta de nuevo; si continúa, avisa al administrador del sistema.');
    }
}

$respuesta->enviar();
