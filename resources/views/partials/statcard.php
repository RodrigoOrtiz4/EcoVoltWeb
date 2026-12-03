<?php
/**
 * StatCard: ícono + valor + etiqueta.
 * @var string $icono  @var string $valor  @var string $etiqueta
 * @var string|null $unidad  @var string $tono success|danger|info|amber|purple|gray
 * @var int $retraso ms para AOS (escalonado 50–100 ms)
 * @var string|null $cambio HTML ya escapado con la diferencia contra otro periodo (Lecturas semanales)
 */
?>
<div class="ev-card ev-statcard h-100" data-aos="fade-up" data-aos-delay="<?= (int) ($retraso ?? 0) ?>">
  <div class="ev-statcard-icono ev-tono-<?= e($tono ?? 'success') ?>"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></div>
  <div class="ev-min-0">
    <div class="ev-statcard-valor"><?= e($valor) ?><?php if (!empty($unidad)): ?><span class="ev-statcard-unidad"><?= e($unidad) ?></span><?php endif; ?></div>
    <div class="ev-statcard-etiqueta"><?= e($etiqueta) ?></div>
    <?php if (!empty($cambio)): ?><div class="ev-statcard-cambio"><?= $cambio ?></div><?php endif; ?>
  </div>
</div>
