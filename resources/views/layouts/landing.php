<?php
/**
 * Layout de la landing (página pública de presentación): barra superior propia,
 * contenido a todo el ancho y pie. Usa los mismos estilos de la marca más landing.css.
 *
 * @var string $contenido  @var string $titulo  @var bool $conSesion
 */
$enlaces = [
    '#problema'   => '¿Por qué EcoVolt?',
    '#como'       => 'Cómo funciona',
    '#funciones'  => 'Funciones',
    '#app'        => 'App móvil',
    '#preguntas'  => 'Preguntas',
];
?>
<!doctype html>
<html lang="es-MX">
<head>
<?= parcial('cabeza', ['titulo' => $titulo ?? '']) ?>
<meta property="og:title" content="EcoVolt · Ahorro de energía para tu escuela">
<meta property="og:description" content="Mide el consumo eléctrico de tu escuela cada semana, detecta el consumo fantasma y enseña a los alumnos a ahorrar energía.">
<link rel="stylesheet" href="<?= e(recurso('css/landing.css')) ?>">
</head>
<body class="ev-landing">
<a class="visually-hidden-focusable ev-saltar" href="#contenido">Saltar al contenido</a>

<header class="ev-landing-barra">
  <nav class="navbar navbar-expand-xl ev-landing-nav" aria-label="Principal">
    <div class="container-xl">
      <a class="ev-marca ev-marca-clara" href="<?= e(url('/')) ?>" aria-label="EcoVolt, inicio">
        <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
        <span><span class="ev-marca-nombre">EcoVolt</span><span class="ev-marca-sub">Brigada Energética</span></span>
      </a>
      <button class="navbar-toggler ev-landing-menu-boton" type="button" data-bs-toggle="collapse" data-bs-target="#landing-menu"
              aria-controls="landing-menu" aria-expanded="false" aria-label="Abrir menú">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <div class="collapse navbar-collapse" id="landing-menu">
        <ul class="navbar-nav mx-xl-auto">
          <?php foreach ($enlaces as $ancla => $texto): ?>
            <li class="nav-item"><a class="nav-link ev-landing-enlace" href="<?= e($ancla) ?>"><?= e($texto) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <div class="ev-landing-acciones">
          <?php if ($conSesion): ?>
            <a class="btn btn-ev-primary" href="<?= e(url('/inicio')) ?>"><i class="fa-solid fa-gauge" aria-hidden="true"></i> Ir a mi panel</a>
          <?php else: ?>
            <a class="btn btn-ev-secondary" href="<?= e(url('/login')) ?>">Iniciar sesión</a>
            <a class="btn btn-ev-primary" href="<?= e(url('/solicitar-cuenta')) ?>">Solicitar cuenta</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
</header>

<main id="contenido">
  <?php if (!empty($flash)): ?>
    <!-- Aviso que llega de una redirección (p. ej. al cerrar sesión); se oculta solo -->
    <div class="ev-landing-aviso" data-ev-aviso-temporal><?= parcial('alerta_formulario', ['alerta' => null, 'flash' => $flash]) ?></div>
  <?php endif; ?>
  <?= $contenido ?>
</main>

<footer class="ev-landing-pie">
  <div class="container-xl">
    <div class="row g-4">
      <div class="col-lg-5">
        <a class="ev-marca" href="<?= e(url('/')) ?>">
          <span class="ev-marca-icono"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
          <span><span class="ev-marca-nombre">EcoVolt</span><span class="ev-marca-sub">Brigada Energética</span></span>
        </a>
        <p class="ev-landing-pie-texto">Gestión del consumo eléctrico y Brigada Energética para escuelas. Medir, cuidar y aprender, en comunidad.</p>
      </div>
      <div class="col-6 col-lg-3 offset-lg-1">
        <p class="ev-landing-pie-titulo">Conoce EcoVolt</p>
        <ul class="ev-landing-pie-lista">
          <?php foreach ($enlaces as $ancla => $texto): ?><li><a href="<?= e($ancla) ?>"><?= e($texto) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <p class="ev-landing-pie-titulo">Tu cuenta</p>
        <ul class="ev-landing-pie-lista">
          <li><a href="<?= e(url('/login')) ?>">Iniciar sesión</a></li>
          <li><a href="<?= e(url('/solicitar-cuenta')) ?>">Solicitar cuenta</a></li>
          <li><a href="<?= e(url('/recuperar')) ?>">Recuperar contraseña</a></li>
        </ul>
      </div>
    </div>
    <p class="ev-landing-pie-legal">© <?= date('Y') ?> EcoVolt · Escuela Primaria Héroes de Chapultepec, Tulancingo de Bravo, Hidalgo.</p>
  </div>
</footer>

<?= parcial('accesibilidad') ?>
<?= parcial('scripts', ['scriptsPagina' => ['js/landing.js']]) ?>
</body>
</html>
