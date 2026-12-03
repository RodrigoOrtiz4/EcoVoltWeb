<?php
/**
 * Layout de las pantallas de cuenta: panel de branding con el degradado
 * de la Guía (7.4) y el formulario a la derecha.
 *
 * @var string $contenido  @var string $titulo  @var bool $formularioAncho
 */
?>
<!doctype html>
<html lang="es-MX">
<head>
<?= parcial('cabeza', ['titulo' => $titulo ?? '']) ?>
</head>
<body<?= !empty($modal) ? ' data-ev-abrir-modal="' . e($modal) . '"' : '' ?><?= !empty($modal) && !empty($alerta) && empty($errores) ? ' data-ev-modal-alerta="' . e((string) $alerta['mensaje']) . '"' : '' ?>>
<div class="ev-acceso-layout">
  <section class="ev-branding" aria-label="EcoVolt">
    <a class="ev-marca" href="<?= e(url('/')) ?>" aria-label="EcoVolt, ir a la página principal">
      <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
      <span><span class="ev-marca-nombre">EcoVolt</span><span class="ev-marca-sub">Brigada Energética</span></span>
    </a>
    <div>
      <h2 class="ev-branding-titulo">Cada kilowatt cuenta. Cuídalo en equipo.</h2>
      <p class="ev-branding-texto">Mide el consumo de tu escuela, detecta el consumo fantasma y aprende a ahorrar energía con tu comunidad.</p>
      <ul class="ev-branding-lista">
        <li><i class="fa-solid fa-gauge-high" aria-hidden="true"></i>Lecturas semanales y alertas de consumo</li>
        <li><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>Reportes de desperdicio y fallas</li>
        <li><i class="fa-solid fa-seedling" aria-hidden="true"></i>Cursos, retos y puntos de impacto</li>
      </ul>
    </div>
    <p class="ev-branding-pie mb-0">Gestión del consumo eléctrico y Brigada Energética</p>
  </section>

  <main class="ev-acceso-panel" id="contenido">
    <div class="ev-acceso-form<?= !empty($formularioAncho) ? ' ancho' : '' ?> animate__animated animate__fadeInUp">
      <?= $contenido ?>
    </div>
  </main>
</div>

<?= parcial('accesibilidad') ?>
<?= parcial('scripts', ['scriptsPagina' => $scriptsPagina ?? []]) ?>
</body>
</html>
