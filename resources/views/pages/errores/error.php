<?php /** @var int $estado @var string $titulo @var string $mensaje @var string $icono @var ?string $detalle */ ?>
<div class="ev-card mx-auto">
  <?= parcial('estado_vacio', [
      'icono'   => $icono,
      'titulo'  => $titulo,
      'mensaje' => $mensaje,
      'siempre' => true,
      'accion'  => '<a class="btn btn-ev-primary" href="' . e(url('/')) . '"><i class="fa-solid fa-house" aria-hidden="true"></i> Ir al inicio</a>',
  ]) ?>
  <?php if (!empty($detalle)): ?>
    <p class="ev-texto-chico ev-texto-gris text-center mb-0"><code><?= e($detalle) ?></code></p>
  <?php endif; ?>
</div>
