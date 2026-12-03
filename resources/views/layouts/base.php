<?php
/**
 * Layout de la aplicación.
 *  - Escritorio (≥ 992 px): barra superior fija con las secciones del rol; las que tienen
 *    varios apartados se despliegan al pasar el cursor (o con clic/teclado).
 *  - Celular y tableta: barra con botón de menú y panel lateral deslizable.
 *
 * @var string $contenido  @var string $titulo  @var string|null $claveMenu
 * @var array<string, int> $contadores  @var string|null $modal  @var list<string> $scriptsPagina
 */
use App\Support\Menu;
use App\Services\Sesion;

$usuario = Sesion::usuario() ?? [];
$menu = Menu::paraRol((string) ($usuario['rol'] ?? ''));
$contadores = $contadores ?? [];
$claveMenu = $claveMenu ?? null;
$subMenu = $subMenu ?? null;
$nombreCompleto = trim(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellido'] ?? ''));
$iniciales = iniciales((string) ($usuario['nombre'] ?? ''), (string) ($usuario['apellido'] ?? ''));
$avisos = $avisos ?? ['noLeidas' => 0, 'elementos' => []];
$rutaActual = \App\Http\Request::desdeGlobales()->ruta;
$contador = static fn (int $n): string => $n > 0 ? '<span class="ev-contador" aria-label="' . $n . ' pendientes">' . $n . '</span>' : '';
?>
<!doctype html>
<html lang="es-MX">
<head>
<?= parcial('cabeza', ['titulo' => $titulo ?? '']) ?>
</head>
<body class="ev-cuerpo-app"<?= !empty($modal) ? ' data-ev-abrir-modal="' . e($modal) . '"' : '' ?><?= !empty($modal) && !empty($alerta) && empty($errores) ? ' data-ev-modal-alerta="' . e((string) $alerta['mensaje']) . '"' : '' ?>>
<a class="visually-hidden-focusable btn btn-ev-primary position-absolute m-2 ev-saltar" href="#contenido">Saltar al contenido</a>

<!-- ============ Barra superior (escritorio) ============ -->
<header class="ev-topbar">
  <div class="ev-topbar-interior">
    <a class="ev-marca ev-marca-clara" href="<?= e(url('/inicio')) ?>" aria-label="EcoVolt, ir al inicio">
      <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
      <span><span class="ev-marca-nombre">EcoVolt</span><span class="ev-marca-sub">Brigada Energética</span></span>
    </a>

    <nav class="ev-topnav" aria-label="Menú principal">
      <ul class="ev-topnav-lista">
        <?php foreach ($menu as $seccion):
            $items = $seccion['items'];
            // Un ítem con submenú (Retos del Docente) se muestra como desplegable con sus opciones
            $conSubmenu = count($items) === 1 && !empty($items[0]['submenu']);
            if (count($items) === 1 && !$conSubmenu):
                $item = $items[0];
                $activo = $claveMenu === $item['clave']; ?>
          <li>
            <a class="ev-topnav-enlace<?= $activo ? ' activo' : '' ?>" href="<?= e(url($item['ruta'])) ?>"<?= $activo ? ' aria-current="page"' : '' ?>>
              <?= e($item['texto']) ?><?= $contador((int) ($contadores[$item['clave']] ?? 0)) ?>
            </a>
          </li>
        <?php else:
                $claves = array_column($items, 'clave');
                $activo = in_array($claveMenu, $claves, true);
                $pendientes = array_sum(array_map(static fn (string $c): int => (int) ($contadores[$c] ?? 0), $claves));
                $etiqueta = $conSubmenu ? $items[0]['texto'] : (string) $seccion['titulo'];
                $esActual = static fn (array $item): bool => $claveMenu === $item['clave'];
                if ($conSubmenu) {
                    $opcionActual = $subMenu ?? $items[0]['submenu'][0]['clave'];
                    $items = $items[0]['submenu'];
                    $esActual = static fn (array $item): bool => $activo && $item['clave'] === $opcionActual;
                }
                $idMenu = 'ev-sub-' . preg_replace('/[^a-z]/', '', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $etiqueta))); ?>
          <li class="dropdown">
            <button class="ev-topnav-enlace<?= $activo ? ' activo' : '' ?>" type="button" id="<?= e($idMenu) ?>"
                    data-bs-toggle="dropdown" data-bs-offset="0,10" aria-expanded="false">
              <?= e($etiqueta) ?><?= $contador($pendientes) ?>
              <i class="fa-solid fa-chevron-down ev-topnav-flecha" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu ev-topnav-menu" aria-labelledby="<?= e($idMenu) ?>">
              <?php foreach ($items as $item):
                  $actual = $esActual($item); ?>
                <a class="ev-topnav-opcion<?= $actual ? ' activo' : '' ?>" href="<?= e(url($item['ruta'])) ?>"<?= $actual ? ' aria-current="page"' : '' ?>>
                  <span class="ev-topnav-opcion-icono"><i class="fa-solid <?= e($item['icono']) ?>" aria-hidden="true"></i></span>
                  <span class="ev-min-0">
                    <span class="ev-topnav-opcion-titulo"><?= e($item['texto']) ?><?= $contador((int) ($contadores[$item['clave']] ?? 0)) ?></span>
                    <span class="ev-topnav-opcion-desc"><?= e($item['descripcion']) ?></span>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          </li>
        <?php endif; endforeach; ?>
      </ul>
    </nav>

    <div class="ev-topbar-acciones">
      <?= parcial('avisos', ['avisos' => $avisos, 'volver' => $rutaActual]) ?>
      <div class="dropdown">
        <button type="button" class="ev-cuenta" data-bs-toggle="dropdown" data-bs-offset="0,10" aria-expanded="false" aria-label="Tu cuenta: <?= e($nombreCompleto) ?>">
          <span class="ev-avatar"><?= e($iniciales) ?></span>
          <span class="ev-cuenta-texto">
            <span class="ev-cuenta-nombre"><?= e($usuario['nombre'] ?? '') ?></span>
            <span class="ev-cuenta-rol"><?= e($usuario['rolEtiqueta'] ?? '') ?></span>
          </span>
          <i class="fa-solid fa-chevron-down ev-topnav-flecha" aria-hidden="true"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end ev-cuenta-menu">
          <div class="ev-cuenta-cabecera">
            <span class="ev-avatar ev-avatar-mediano"><?= e($iniciales) ?></span>
            <span class="ev-min-0">
              <span class="ev-persona-nombre d-block text-truncate"><?= e($nombreCompleto) ?></span>
              <span class="ev-persona-sub d-block text-truncate"><?= e($usuario['correo'] ?? '') ?></span>
            </span>
          </div>
          <div class="ev-cuenta-escuela"><i class="fa-solid fa-school" aria-hidden="true"></i><span><?= e($usuario['institucion']['nombre'] ?? '') ?></span></div>
          <a class="dropdown-item<?= $claveMenu === 'perfil' ? ' active' : '' ?>" href="<?= e(url('/perfil')) ?>"><i class="fa-regular fa-user" aria-hidden="true"></i>Mi perfil</a>
          <hr class="dropdown-divider">
          <form method="post" action="<?= e(url('/salir')) ?>">
            <?= campo_csrf() ?>
            <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- ============ Barra y menú lateral (celular y tableta) ============ -->
<div class="ev-barra-movil">
  <button class="btn btn-icono" type="button" data-bs-toggle="offcanvas" data-bs-target="#ev-menu" aria-controls="ev-menu" aria-label="Abrir menú">
    <i class="fa-solid fa-bars" aria-hidden="true"></i>
  </button>
  <span class="ev-marca-nombre">EcoVolt</span>
  <div class="ms-auto"><?= parcial('avisos', ['avisos' => $avisos, 'volver' => $rutaActual, 'clase' => 'ev-campana-oscura']) ?></div>
</div>

<aside class="ev-sidebar offcanvas offcanvas-start" tabindex="-1" id="ev-menu" aria-label="Menú principal">
  <div class="ev-sidebar-interior">
    <div class="d-flex align-items-start justify-content-between">
      <a class="ev-marca" href="<?= e(url('/inicio')) ?>">
        <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
        <span><span class="ev-marca-nombre">EcoVolt</span><span class="ev-marca-sub">Brigada Energética</span></span>
      </a>
      <button type="button" class="btn-close btn-close-white mt-2" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
    </div>

    <nav class="ev-nav">
      <?php foreach ($menu as $seccion): ?>
        <?php if ($seccion['titulo'] !== null): ?><div class="ev-nav-seccion"><?= e($seccion['titulo']) ?></div><?php endif; ?>
        <?php foreach ($seccion['items'] as $padre):
            // En el panel lateral, un ítem con submenú se muestra como sus opciones
            $opciones = !empty($padre['submenu']) ? $padre['submenu'] : [$padre];
            foreach ($opciones as $item):
              $activo = $claveMenu === $padre['clave'] && ($item === $padre || $item['clave'] === ($subMenu ?? $opciones[0]['clave'])); ?>
          <a class="ev-nav-item<?= $activo ? ' ev-nav-item-active' : '' ?>" href="<?= e(url($item['ruta'])) ?>"<?= $activo ? ' aria-current="page"' : '' ?>>
            <i class="fa-solid <?= e($item['icono']) ?>" aria-hidden="true"></i>
            <span><?= e($item['texto']) ?></span>
            <?php if (!empty($contadores[$item['clave']])): ?>
              <?= $contador((int) $contadores[$item['clave']]) ?>
            <?php endif; ?>
          </a>
        <?php endforeach; endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="ev-sidebar-pie">
      <div class="ev-institucion"><i class="fa-solid fa-school" aria-hidden="true"></i><span><?= e($usuario['institucion']['nombre'] ?? '') ?></span></div>
      <div class="dropup">
        <button type="button" class="ev-perfil" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="ev-avatar"><?= e($iniciales) ?></span>
          <span class="ev-min-0">
            <span class="ev-perfil-nombre d-block text-truncate"><?= e($nombreCompleto) ?></span>
            <span class="ev-perfil-rol d-block"><?= e($usuario['rolEtiqueta'] ?? '') ?></span>
          </span>
          <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="<?= e(url('/perfil')) ?>"><i class="fa-regular fa-user" aria-hidden="true"></i>Mi perfil</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= e(url('/salir')) ?>">
              <?= campo_csrf() ?>
              <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </div>
</aside>

<!-- ============ Contenido ============ -->
<main class="ev-contenido" id="contenido" tabindex="-1">
  <div class="ev-contenido-interior animate__animated animate__fadeIn">
    <?= $contenido ?>
  </div>
</main>

<footer class="ev-pie-app">
  <div class="ev-pie-interior">
    <span><i class="fa-solid fa-leaf" aria-hidden="true"></i> EcoVolt · <?= e($usuario['institucion']['nombre'] ?? '') ?></span>
    <span><?= date('Y') ?></span>
  </div>
</footer>

<?= parcial('accesibilidad') ?>
<?= parcial('scripts', ['scriptsPagina' => $scriptsPagina ?? []]) ?>
</body>
</html>
