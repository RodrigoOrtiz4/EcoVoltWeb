<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;

/**
 * Campana de avisos de la barra superior.
 *   POST /avisos/{id}/abrir     lo marca como leído y lleva a su sección
 *   POST /avisos/leer-todos     marca todos como leídos
 */
final class AvisosController extends Controlador
{
    public function abrir(Request $request): Respuesta
    {
        $id = $request->parametroEntero('id');
        $this->api->put("/notificaciones/{$id}/leida");
        $destino = $this->enlaceDe($id);
        $this->olvidarAvisos();
        return $this->redirigir($destino);
    }

    public function leerTodos(Request $request): Respuesta
    {
        $this->api->post('/notificaciones/leer-todas');
        $this->olvidarAvisos();
        $volver = $request->entrada('volver');
        return $this->redirigir(self::rutaSegura($volver) ?? '/inicio');
    }

    /** El enlace sale del aviso que guardó la API, nunca de lo que envía el navegador. */
    private function enlaceDe(int $id): string
    {
        foreach ($this->avisos()['elementos'] as $aviso) {
            if ((int) $aviso['id'] === $id) {
                return self::rutaSegura($aviso['enlace'] ?? null) ?? '/inicio';
            }
        }
        return '/inicio';
    }

    /** Solo rutas internas ("/alertas"), nunca a otro sitio ("//sitio.com", "https://..."). */
    private static function rutaSegura(?string $ruta): ?string
    {
        return is_string($ruta) && preg_match('#^/(?![/\\\\])[A-Za-z0-9/_\-?=&.]*$#', $ruta) ? $ruta : null;
    }
}
