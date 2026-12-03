<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Errores;
use App\Http\Request;
use App\Http\Respuesta;

/**
 * Avance y posiciones (Administrativo y Docente; RF-029, RF-036, RF-037):
 *   /avance               resumen por grupo y grupos con menor desempeño
 *   /avance/grupos/{id}   tabla de posiciones, avance por alumno y resultados por sesión
 */
final class AvanceController extends Controlador
{
    public function index(Request $request): Respuesta
    {
        $r = $this->api->get('/avance');
        return $this->vista('avance/resumen', [
            'titulo'        => 'Avance y posiciones',
            'claveMenu'     => 'avance',
            'avance'        => $r->ok ? $r->datos : null,
            'alerta'        => $r->ok ? null : ['tipo' => 'danger', 'mensaje' => (string) $r->mensaje],
        ]);
    }

    public function grupo(Request $request): Respuesta
    {
        $r = $this->api->get('/avance/grupos/' . $request->parametroEntero('id'));
        if (!$r->ok) {
            return Errores::pagina($r->estado === 404 ? 404 : 500);
        }
        return $this->vista('avance/grupo', [
            'titulo'        => 'Avance de ' . $r->datos['grupo']['nombre'],
            'claveMenu'     => 'avance',
            'datos'         => $r->datos,
            'scriptsPagina' => ['vendor/chartjs/chart.umd.min.js', 'js/avance.js'],
        ]);
    }
}
