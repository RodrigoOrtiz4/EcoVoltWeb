<?php
/**
 * Bloques de una lección como los ve el alumno (curso publicado: ya no se editan).
 * @var list<array> $bloques  texto | nota (tono consejo/dato/aviso) | lista | imagen
 */
$tonos = ['consejo' => 'fa-lightbulb', 'dato' => 'fa-wand-magic-sparkles', 'aviso' => 'fa-triangle-exclamation'];
?>
<div class="ev-leccion-bloques">
  <?php foreach ($bloques as $b): ?>
    <?php if ($b['tipo'] === 'texto'): ?>
      <?php foreach (preg_split('/\n\s*\n/u', (string) $b['texto']) as $parrafo): ?>
        <p class="ev-bloque-texto"><?= nl2br(e(trim($parrafo))) ?></p>
      <?php endforeach; ?>
    <?php elseif ($b['tipo'] === 'nota'): $tono = isset($tonos[$b['tono'] ?? '']) ? $b['tono'] : 'dato'; ?>
      <div class="ev-bloque-nota ev-nota-<?= $tono ?>">
        <span class="ev-bloque-nota-icono"><i class="fa-solid <?= $tonos[$tono] ?>" aria-hidden="true"></i></span>
        <div><?php if (($b['titulo'] ?? '') !== ''): ?><p class="ev-bloque-nota-titulo"><?= e($b['titulo']) ?></p><?php endif; ?>
          <p class="mb-0"><?= nl2br(e((string) $b['texto'])) ?></p></div>
      </div>
    <?php elseif ($b['tipo'] === 'lista'): ?>
      <div class="ev-bloque-lista">
        <?php if (($b['titulo'] ?? '') !== ''): ?><p class="ev-bloque-lista-titulo"><?= e($b['titulo']) ?></p><?php endif; ?>
        <ul><?php foreach ($b['elementos'] ?? [] as $x): ?><li><i class="fa-solid fa-check" aria-hidden="true"></i><span><?= e($x) ?></span></li><?php endforeach; ?></ul>
      </div>
    <?php elseif ($b['tipo'] === 'imagen'): ?>
      <figure class="ev-bloque-imagen">
        <img src="<?= e(url('/cursos/imagenes/' . $b['imagen'])) ?>" alt="<?= e($b['pie'] ?? '') ?>" loading="lazy">
        <?php if (($b['pie'] ?? '') !== ''): ?><figcaption><?= e($b['pie']) ?></figcaption><?php endif; ?>
      </figure>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
