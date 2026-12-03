<?php

declare(strict_types=1);

/**
 * Arranque de la app web: autocarga, configuración, ayudantes de vista y zona horaria.
 */

define('WEB_RAIZ', dirname(__DIR__));

// Autocarga PSR-4 sin Composer (como Laravel): App\X\Y  ->  app/X/Y.php
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $archivo = WEB_RAIZ . '/app/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

App\Support\Config::cargar(WEB_RAIZ . '/.env');

require WEB_RAIZ . '/app/helpers.php';

date_default_timezone_set('UTC');
