<?php
/**
 * Campana de avisos (lecturas faltantes, alertas de consumo, solicitudes de cuenta).
 * Cada aviso es un botón POST: se marca como leído y lleva a su sección.
 *
 * @var array{noLeidas: int, elementos: list<array>} $avisos  @var string $volver ruta actual
 * @var string $clase clase extra del botón (barra clara u oscura)
 */
$noLeidas = (int) ($avisos['noLeidas'] ?? 0);
$iconos = [
    'alerta_consumo'   => ['fa-triangle-exclamation', 'amber'],
    'lectura_faltante' => ['fa-gauge-high', 'info'],
    'solicitud_cuenta' => ['fa-user-clock', 'purple'],
    'reporte_nuevo'    => ['fa-clipboard-list', 'success'],
    'curso_publicado'  => ['fa-graduation-cap', 'success'],
    'lectura_registrada' => ['fa-gauge-high', 'success'],
    'retos_por_validar' => ['fa-medal', 'amber'],
    'respaldo_error'   => ['fa-triangle-exclamation', 'danger'],
    'respaldo_restaurado' => ['fa-clock-rotate-left', 'info'],
];
?>
<div class="dropdown">
  <button type="button" class="ev-campana <?= e($clase ?? '') ?>" data-bs-toggle="dropdown" data-bs-offset="0,10" aria-expanded="false"
          aria-label="Avisos<?= $noLeidas > 0 ? ': ' . $noLeidas . ' sin leer' : '' ?>">
    <i class="fa-regular fa-bell" aria-hidden="true"></i>
    <?php if ($noLeidas > 0): ?><span class="ev-campana-contador" aria-hidden="true"><?= $noLeidas > 9 ? '9+' : $noLeidas ?></span><?php endif; ?>
  </button>
  <div class="dropdown-menu dropdown-menu-end ev-avisos-menu">
    <div class="ev-avisos-cabecera">
      <span class="chart-titulo">Avisos</span>
      <?php if ($noLeidas > 0): ?>
        <form method="post" action="<?= e(url('/avisos/leer-todos')) ?>">
          <?= campo_csrf() ?>
          <input type="hidden" name="volver" value="<?= e($volver) ?>">
          <button type="submit" class="btn btn-ev-texto btn-sm">Marcar todos como leídos</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (($avisos['elementos'] ?? []) === []): ?>
      <p class="ev-avisos-vacio"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i> No tienes avisos.</p>
    <?php else: ?>
      <?php foreach ($avisos['elementos'] as $aviso): [$icono, $tono] = $iconos[$aviso['tipo']] ?? ['fa-bell', 'gray']; ?>
        <form method="post" action="<?= e(url('/avisos/' . (int) $aviso['id'] . '/abrir')) ?>">
          <?= campo_csrf() ?>
          <button type="submit" class="ev-aviso<?= $aviso['leida'] ? '' : ' no-leido' ?>">
            <span class="ev-aviso-icono ev-tono-<?= e($tono) ?>"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
            <span class="ev-min-0">
              <span class="ev-aviso-titulo"><?= e($aviso['titulo']) ?><?= $aviso['leida'] ? '' : '<span class="visually-hidden"> (sin leer)</span>' ?></span>
              <span class="ev-aviso-mensaje"><?= e($aviso['mensaje']) ?></span>
              <span class="ev-aviso-fecha"><?= e(fecha_local($aviso['creadaEn'], true)) ?></span>
            </span>
          </button>
        </form>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
