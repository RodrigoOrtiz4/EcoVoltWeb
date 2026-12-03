<?php /** @var string $titulo @var string|null $subtitulo @var string|null $acciones HTML ya escapado */ ?>
<header class="ev-encabezado-pagina">
  <div>
    <h1 class="page-titulo"><?= e($titulo) ?></h1>
    <?php if (!empty($subtitulo)): ?><p class="page-subtitulo"><?= e($subtitulo) ?></p><?php endif; ?>
  </div>
  <?php if (!empty($acciones)): ?><div class="ev-acciones"><?= $acciones ?></div><?php endif; ?>
</header>
