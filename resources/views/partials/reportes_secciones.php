<?php
/**
 * Pestañas de Reportes: la lista y sus estadísticas.
 * @var string $activa lista|estadisticas
 */
$secciones = [
    'lista'        => ['Lista', 'fa-list', '/reportes'],
    'estadisticas' => ['Estadísticas', 'fa-chart-column', '/reportes/estadisticas'],
];
?>
<nav class="ev-pestanas mb-3" aria-label="Secciones de Reportes">
  <?php foreach ($secciones as $clave => [$texto, $icono, $ruta]): ?>
    <a href="<?= e(url($ruta)) ?>"<?= $clave === $activa ? ' class="activa" aria-current="page"' : '' ?>>
      <i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i> <?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>
