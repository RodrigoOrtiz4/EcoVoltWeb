<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Support\Vista;
use App\Services\ApiClient;
use App\Services\ApiRespuesta;
use App\Services\Sesion;

/**
 * Base de los controladores: recibe la solicitud, llama a la API y decide la vista.
 * Las vistas reciben siempre: $errores (por campo), $alerta (mensaje general) y $viejo (lo capturado).
 */
abstract class Controlador
{
    protected readonly ApiClient $api;

    public function __construct(protected readonly Request $request)
    {
        $this->api = new ApiClient($request->ip);
    }

    /** @param array<string, mixed> $datos */
    protected function vista(string $plantilla, array $datos = [], string $layout = 'base', int $estado = 200): Respuesta
    {
        $datos += [
            'errores'   => [],
            'alerta'    => null,
            'viejo'     => [],
            'claveMenu' => null,
            'modal'     => null,
        ];
        $datos['flash'] = Sesion::tomarFlash();
        if ($layout === 'base') {
            $datos['contadores'] = $this->contadoresMenu();
            $datos['avisos'] = $this->avisos();
        }
        return Respuesta::html(Vista::pagina($plantilla, $datos, $layout), $estado);
    }

    /**
     * Números junto a los ítems del menú: solicitudes pendientes del administrativo y envíos de
     * retos por validar del docente (solo en la opción «Validar envíos» de Retos).
     * Se guardan 60 s en la sesión para no consultar la API en cada página.
     *
     * @return array<string, int>
     */
    protected function contadoresMenu(bool $refrescar = false): array
    {
        $rol = Sesion::rol();
        if ($rol !== 'ADMINISTRATIVO' && $rol !== 'DOCENTE') {
            return [];
        }
        $cache = Sesion::leer('contadores');
        if (!$refrescar && is_array($cache) && ($cache['hasta'] ?? 0) > time()) {
            return $cache['valores'];
        }
        if ($rol === 'DOCENTE') {
            $r = $this->api->get('/retos');
            $valores = ['validar' => $r->ok ? (int) ($r->datos['porValidar'] ?? 0) : 0];
        } else {
            $r = $this->api->get('/usuarios', ['estado' => 'PENDIENTE', 'porPagina' => 1]);
            $valores = ['solicitudes' => $r->ok ? (int) ($r->datos['total'] ?? 0) : 0];
        }
        Sesion::guardar('contadores', ['hasta' => time() + 60, 'valores' => $valores]);
        return $valores;
    }

    /**
     * Avisos de la campana (lecturas faltantes, alertas, solicitudes).
     * Se guardan 60 s en la sesión; se olvidan al leerlos, al marcar alertas como vistas o al responder una solicitud.
     *
     * @return array{noLeidas: int, elementos: list<array>}
     */
    protected function avisos(): array
    {
        $cache = Sesion::leer('avisos');
        if (is_array($cache) && ($cache['hasta'] ?? 0) > time()) {
            return $cache['valores'];
        }
        $r = $this->api->get('/notificaciones', ['limite' => 6]);
        $valores = $r->ok ? $r->datos : ['noLeidas' => 0, 'elementos' => []];
        Sesion::guardar('avisos', ['hasta' => time() + 60, 'valores' => $valores]);
        return $valores;
    }

    protected function olvidarAvisos(): void
    {
        Sesion::olvidar('avisos');
    }

    protected function redirigir(string $ruta): Respuesta
    {
        return Respuesta::redirigir($ruta);
    }

    /**
     * Datos de error de una respuesta fallida para la vista.
     * @return array{errores: array<string, string>, alerta: array{tipo: string, mensaje: string}}
     */
    protected function erroresDe(ApiRespuesta $r): array
    {
        return [
            'errores' => $r->campos,
            'alerta'  => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
        ];
    }

    /** @return array<string, mixed> */
    protected function usuario(): array
    {
        return Sesion::usuario() ?? [];
    }
}
