<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Menu;
use App\Http\Request;
use App\Http\Respuesta;
use App\Services\Sesion;

/** Inicio: resumen del Administrativo y accesos a las secciones de cada rol. */
final class InicioController extends Controlador
{
    public function inicio(Request $request): Respuesta
    {
        $rol = (string) Sesion::rol();
        $accesos = [];
        foreach (Menu::paraRol($rol) as $seccion) {
            foreach ($seccion['items'] as $item) {
                if ($item['clave'] !== 'inicio') {
                    $accesos[] = $item + ['seccion' => $seccion['titulo']];
                }
            }
        }

        $resumen = [];
        if ($rol === 'ADMINISTRATIVO') {
            $activos = $this->api->get('/usuarios', ['estado' => 'ACTIVO', 'porPagina' => 1]);
            $resumen = [
                'usuariosActivos' => $activos->ok ? (int) $activos->datos['total'] : null,
                'solicitudes'     => $this->contadoresMenu(true)['solicitudes'] ?? 0,
            ];
        }

        return $this->vista('inicio/inicio', [
            'titulo'    => 'Inicio',
            'claveMenu' => 'inicio',
            'usuario'   => $this->usuario(),
            'accesos'   => $accesos,
            'resumen'   => $resumen,
        ]);
    }
}
