<?php

declare(strict_types=1);

/**
 * Glosario único de la web (RNF-U-004): mismos términos que el escritorio y el móvil.
 * Las vistas lo usan con texto('grupo', 'clave').
 */

return [
    'estado_usuario' => [
        'ACTIVO'    => 'Activa',
        'INACTIVO'  => 'Desactivada',
        'PENDIENTE' => 'Pendiente',
        'RECHAZADO' => 'Rechazada',
    ],
    // Color de insignia por estado (Guía 7.3 / 7.10)
    'insignia_estado_usuario' => [
        'ACTIVO'    => 'success',
        'INACTIVO'  => 'gray',
        'PENDIENTE' => 'amber',
        'RECHAZADO' => 'danger',
    ],
    // Estatus de reporte (Guía 7.10): Recibido = Info, En atención = Amber, Resuelto = Éxito, Descartado = gris
    // Tipo de reporte (migración 006): lo elige quien reporta en la app móvil
    'tipo_reporte' => [
        'desperdicio'        => 'Desperdicio',
        'falla'              => 'Falla',
    ],
    'icono_tipo_reporte' => [
        'desperdicio'        => 'fa-solid fa-plug-circle-exclamation',
        'falla'              => 'fa-solid fa-screwdriver-wrench',
    ],
    'estatus_reporte' => [
        'recibido'           => 'Recibido',
        'en_atencion'        => 'En atención',
        'resuelto'           => 'Resuelto',
        'descartado'         => 'Descartado',
    ],
    'insignia_estatus_reporte' => [
        'recibido'           => 'info',
        'en_atencion'        => 'amber',
        'resuelto'           => 'success',
        'descartado'         => 'gray',
    ],
    'icono_estatus_reporte' => [
        'recibido'           => 'fa-inbox',
        'en_atencion'        => 'fa-screwdriver-wrench',
        'resuelto'           => 'fa-circle-check',
        'descartado'         => 'fa-ban',
    ],
    'mensaje' => [
        'servidor_no_disponible' => 'No pudimos conectar con el servidor. Revisa tu conexión e intenta de nuevo.',
        'sesion_expirada'        => 'Tu sesión expiró. Inicia sesión de nuevo para continuar.',
        'formulario_caducado'    => 'El formulario caducó. Vuelve a enviarlo.',
    ],
];
