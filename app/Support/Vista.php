<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Plantillas PHP: las vistas SOLO presentan (sin consultas ni reglas de negocio).
 *
 *   Vista::pagina('auth/login', ['titulo' => 'Iniciar sesión'], 'acceso')
 *     -> renderiza resources/views/pages/auth/login.php dentro de resources/views/layouts/acceso.php
 */
final class Vista
{
    private const RAIZ = WEB_RAIZ . '/resources/views';

    private function __construct()
    {
    }

    /** @param array<string, mixed> $datos */
    public static function pagina(string $plantilla, array $datos = [], string $layout = 'base'): string
    {
        $contenido = self::archivo(self::RAIZ . "/pages/{$plantilla}.php", $datos);
        return self::archivo(self::RAIZ . "/layouts/{$layout}.php", $datos + ['contenido' => $contenido]);
    }

    /** Componente reutilizable de resources/views/partials. @param array<string, mixed> $datos */
    public static function parcial(string $nombre, array $datos = []): string
    {
        return self::archivo(self::RAIZ . "/partials/{$nombre}.php", $datos);
    }

    /**
     * Los nombres internos llevan "__" para no chocar con los datos de la vista
     * (antes, un dato llamado "ruta" se perdía porque coincidía con esta variable).
     *
     * @param array<string, mixed> $__datos
     */
    private static function archivo(string $__archivo, array $__datos): string
    {
        if (!is_file($__archivo)) {
            throw new RuntimeException("No existe la vista {$__archivo}");
        }
        extract($__datos, EXTR_SKIP);
        ob_start();
        try {
            require $__archivo;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
