<?php
/**
 * Pestañas de Retos: sus retos y los envíos por validar.
 * @var string $activa retos|validar  @var int $porValidar
 */
$porValidar = (int) ($porValidar ?? 0);
?>
<nav class="ev-pestanas mb-3" aria-label="Secciones de Retos">
  <a href="<?= e(url('/retos')) ?>"<?= $activa === 'retos' ? ' class="activa" aria-current="page"' : '' ?>>
    <i class="fa-solid fa-medal" aria-hidden="true"></i> Mis retos</a>
  <a href="<?= e(url('/retos/validar')) ?>"<?= $activa === 'validar' ? ' class="activa" aria-current="page"' : '' ?>>
    <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Validar envíos<?php if ($porValidar > 0): ?>
    <span class="ev-pestana-contador" aria-label="<?= $porValidar ?> por validar"><?= $porValidar > 99 ? '99+' : $porValidar ?></span><?php endif; ?></a>
</nav>
