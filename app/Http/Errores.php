<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\Config;
use App\Support\Vista;
use App\Services\Sesion;

/** Páginas de error con la voz de la Guía: qué pasó y qué hacer. */
final class Errores
{
    private const TEXTOS = [
        403 => ['No tienes acceso a esta sección', 'Tu rol no tiene permiso para ver esta página. Si crees que es un error, pídele acceso al administrador.', 'fa-lock'],
        404 => ['No encontramos esta página', 'La dirección no existe o cambió. Revisa el enlace o vuelve al inicio.', 'fa-map-signs'],
        500 => ['Algo salió mal', 'Ocurrió un error inesperado. Intenta de nuevo; si continúa, avisa al administrador del sistema.', 'fa-bug'],
    ];

    private function __construct()
    {
    }

    public static function pagina(int $estado, ?string $detalle = null): Respuesta
    {
        [$titulo, $mensaje, $icono] = self::TEXTOS[$estado] ?? self::TEXTOS[500];
        $datos = [
            'titulo'  => $titulo,
            'mensaje' => $mensaje,
            'icono'   => $icono,
            'estado'  => $estado,
            'detalle' => Config::esDesarrollo() ? $detalle : null,
        ];
        $layout = Sesion::autenticado() ? 'base' : 'simple';
        return Respuesta::html(Vista::pagina('errores/error', $datos + ['claveMenu' => null], $layout), $estado);
    }
}
