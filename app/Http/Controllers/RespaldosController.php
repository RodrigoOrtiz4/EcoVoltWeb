<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/**
 * Respaldos de la institución (Administrativo):
 *   /respaldos            los respaldos que se generan solos cada noche y lo que ha pasado con ellos
 *   /respaldos/restaurar  vuelve los datos al respaldo elegido (confirma con el nombre de la institución)
 *
 * El Administrativo no genera ni sube respaldos. Al restaurar, la API cierra todas las sesiones de la
 * institución, también esta: se cierra la sesión web y se vuelve al inicio de sesión con el resultado.
 */
final class RespaldosController extends Controlador
{
    private const FORMATO_ID = '/^(diario|previo)_\d{8}-\d{6}$/';

    public function index(Request $request): Respuesta
    {
        return $this->vistaRespaldos([]);
    }

    public function restaurar(Request $request): Respuesta
    {
        $id = $request->entrada('respaldo');
        $confirmacion = $request->entrada('confirmacion');
        if (preg_match(self::FORMATO_ID, $id) !== 1) {
            Sesion::flash('danger', 'Elige un respaldo de la lista.');
            return $this->redirigir('/respaldos');
        }

        @set_time_limit(330);
        $r = $this->api->post("/respaldos/{$id}/restaurar", ['confirmacion' => $confirmacion]);
        if (!$r->ok) {
            // El nombre mal escrito se corrige en el mismo modal; cualquier otro motivo se explica en la página
            if (isset($r->campos['confirmacion'])) {
                return $this->vistaRespaldos($this->erroresDe($r) + ['modal' => 'modal-restaurar', 'elegido' => $id, 'viejo' => ['confirmacion' => $confirmacion]], 422);
            }
            return $this->vistaRespaldos(['alerta' => ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje]], $r->estado >= 400 ? $r->estado : 500);
        }

        // La API ya cerró todas las sesiones de la institución
        Sesion::cerrar();
        Sesion::iniciar();
        Sesion::flash('success', (string) $r->datos['mensaje']);
        return $this->redirigir('/login');
    }

    private function vistaRespaldos(array $datos, int $estado = 200): Respuesta
    {
        $r = $this->api->get('/respaldos');
        $datos += [
            'titulo'    => 'Respaldos',
            'claveMenu' => 'respaldos',
            'respaldos' => $r->ok ? $r->datos : null,
            'scriptsPagina' => ['js/respaldos.js'],
        ];
        if (!$r->ok && !isset($datos['alerta'])) {
            $datos['alerta'] = ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje];
        }
        return $this->vista('respaldos/index', $datos, 'base', $estado);
    }
}
