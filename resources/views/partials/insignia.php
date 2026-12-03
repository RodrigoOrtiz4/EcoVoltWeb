<?php
/**
 * IconBadge / insignia de estado.
 * @var string $texto
 * @var string $tono success|danger|info|amber|purple|gray
 * @var string|null $icono
 */
?>
<span class="ev-badge ev-badge-<?= e($tono ?? 'gray') ?>"><?php if (!empty($icono)): ?><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i><?php endif; ?><?= e($texto) ?></span>
