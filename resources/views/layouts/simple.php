<?php /** Layout mínimo y centrado (errores sin sesión). @var string $contenido @var string $titulo */ ?>
<!doctype html>
<html lang="es-MX">
<head>
<?= parcial('cabeza', ['titulo' => $titulo ?? '']) ?>
</head>
<body>
<main class="ev-acceso-panel min-vh-100" id="contenido">
  <div class="ev-acceso-form animate__animated animate__fadeIn">
    <a class="ev-marca text-reset mb-4 px-0" href="<?= e(url('/')) ?>">
      <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
      <span class="ev-marca-nombre">EcoVolt</span>
    </a>
    <?= $contenido ?>
  </div>
</main>
<?= parcial('scripts') ?>
</body>
</html>
