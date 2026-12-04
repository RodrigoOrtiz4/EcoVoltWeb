<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Menú (barra superior en escritorio, panel lateral en celular) y permisos
 * por sección: una sola fuente de verdad.
 * Cada ítem se muestra solo a sus roles (Guía 7.7) y el router usa los
 * mismos roles para proteger la página (Guía 9.8).
 *
 * Una sección con un solo ítem se muestra como enlace directo en la barra superior.
 * El Docente tiene pocas secciones: su menú va desplegado (un botón por sección).
 * Un ítem con 'submenu' se muestra como desplegable en la barra superior y como sus
 * opciones en el panel lateral; la página marca la opción con \$subMenu (su 'clave').
 */
final class Menu
{
    private const A = 'ADMINISTRATIVO';
    private const O = 'OPERATIVO';
    private const D = 'DOCENTE';

    /** Roles cuyo menú no usa desplegables. */
    private const MENU_DESPLEGADO = [self::D];

    private function __construct()
    {
    }

    /** @return list<array{titulo: ?string, items: list<array{clave: string, texto: string, descripcion: string, icono: string, ruta: string, roles: list<string>}>}> */
    public static function secciones(): array
    {
        return [
            ['titulo' => null, 'items' => [
                ['clave' => 'inicio', 'texto' => 'Inicio', 'descripcion' => 'Resumen de tu cuenta', 'icono' => 'fa-house', 'ruta' => '/inicio', 'roles' => [self::A, self::O, self::D]],
            ]],
            ['titulo' => 'Consumo', 'items' => [
                ['clave' => 'desglose', 'texto' => 'Desglose de carga', 'descripcion' => 'Consumo por área y vida útil de los activos', 'icono' => 'fa-layer-group', 'ruta' => '/consumo/desglose-carga', 'roles' => [self::A]],
                ['clave' => 'recibos', 'texto' => 'Recibos CFE', 'descripcion' => 'Consumo y monto de cada recibo', 'icono' => 'fa-file-invoice-dollar', 'ruta' => '/consumo/recibos-cfe', 'roles' => [self::A]],
            ]],
            ['titulo' => 'Medidor', 'items' => [
                ['clave' => 'lecturas-medidor', 'texto' => 'Lecturas semanales', 'descripcion' => 'Inicio y cierre de cada semana de clases', 'icono' => 'fa-gauge-high', 'ruta' => '/lecturas-medidor', 'roles' => [self::A]],
                ['clave' => 'alertas', 'texto' => 'Alertas', 'descripcion' => 'Consumo fantasma y consumo excesivo', 'icono' => 'fa-triangle-exclamation', 'ruta' => '/alertas', 'roles' => [self::A]],
            ]],
            ['titulo' => 'Brigada', 'items' => [
                ['clave' => 'reportes', 'texto' => 'Reportes', 'descripcion' => 'Fallas y desperdicios reportados', 'icono' => 'fa-clipboard-list', 'ruta' => '/reportes', 'roles' => [self::A, self::O]],
            ]],
            ['titulo' => 'Aprendizaje', 'items' => [
                ['clave' => 'grupos', 'texto' => 'Grupos', 'descripcion' => 'Tus grupos, sus códigos y sus alumnos', 'icono' => 'fa-people-group', 'ruta' => '/grupos', 'roles' => [self::D]],
                ['clave' => 'cursos', 'texto' => 'Cursos', 'descripcion' => 'Evaluación, lecciones y publicación', 'icono' => 'fa-book-open', 'ruta' => '/cursos', 'roles' => [self::D]],
                ['clave' => 'retos', 'texto' => 'Retos', 'descripcion' => 'Crea retos y valida los que envían tus alumnos', 'icono' => 'fa-medal', 'ruta' => '/retos', 'roles' => [self::D],
                 'submenu' => [
                     ['clave' => 'mis', 'texto' => 'Mis retos', 'descripcion' => 'Crea, publica y cierra tus retos', 'icono' => 'fa-medal', 'ruta' => '/retos'],
                     ['clave' => 'validar', 'texto' => 'Validar envíos', 'descripcion' => 'Valida o rechaza lo que enviaron tus alumnos', 'icono' => 'fa-clipboard-check', 'ruta' => '/retos/validar'],
                 ]],
                ['clave' => 'avance', 'texto' => 'Avance y posiciones', 'descripcion' => 'Desempeño por grupo y tabla de posiciones', 'icono' => 'fa-ranking-star', 'ruta' => '/avance', 'roles' => [self::A, self::D]],
            ]],
            ['titulo' => 'Administración', 'items' => [
                ['clave' => 'usuarios', 'texto' => 'Usuarios', 'descripcion' => 'Cuentas de tu institución', 'icono' => 'fa-users', 'ruta' => '/usuarios', 'roles' => [self::A]],
                ['clave' => 'solicitudes', 'texto' => 'Solicitudes', 'descripcion' => 'Cuentas por aceptar o rechazar', 'icono' => 'fa-user-clock', 'ruta' => '/usuarios/solicitudes', 'roles' => [self::A]],
                ['clave' => 'umbrales', 'texto' => 'Umbrales de alerta', 'descripcion' => 'Cuándo se avisa de un consumo alto', 'icono' => 'fa-sliders', 'ruta' => '/umbrales', 'roles' => [self::A]],
                ['clave' => 'respaldos', 'texto' => 'Respaldos', 'descripcion' => 'Copias de cada noche y restauración', 'icono' => 'fa-clock-rotate-left', 'ruta' => '/respaldos', 'roles' => [self::A]],
            ]],
        ];
    }

    /** Menú filtrado para un rol (sin secciones vacías). */
    public static function paraRol(string $rol): array
    {
        $resultado = [];
        foreach (self::secciones() as $seccion) {
            $items = array_values(array_filter($seccion['items'], static fn (array $i): bool => in_array($rol, $i['roles'], true)));
            if ($items === []) {
                continue;
            }
            if (in_array($rol, self::MENU_DESPLEGADO, true)) {
                // Una sección por ítem; el título solo en la primera (panel lateral del celular).
                foreach ($items as $i => $item) {
                    $resultado[] = ['titulo' => $i === 0 ? $seccion['titulo'] : null, 'items' => [$item]];
                }
            } else {
                $resultado[] = ['titulo' => $seccion['titulo'], 'items' => $items];
            }
        }
        return $resultado;
    }

    public static function item(string $clave): ?array
    {
        foreach (self::secciones() as $seccion) {
            foreach ($seccion['items'] as $item) {
                if ($item['clave'] === $clave) {
                    return $item;
                }
            }
        }
        return null;
    }

    /** @return list<string> */
    public static function roles(string $clave): array
    {
        return self::item($clave)['roles'] ?? [];
    }
}
