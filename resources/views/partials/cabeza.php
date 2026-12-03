<?php
/**
 * <head> común. Aplica las preferencias de accesibilidad ANTES de pintar
 * la página para que no haya parpadeo (script en línea con nonce).
 *
 * @var string $titulo
 */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="EcoVolt: gestión del consumo eléctrico y Brigada Energética.">
<title><?= e(($titulo ?? '') !== '' ? $titulo . ' · EcoVolt' : 'EcoVolt') ?></title>
<link rel="icon" href="<?= e(recurso('img/favicon.svg')) ?>" type="image/svg+xml">
<script nonce="<?= e(nonce()) ?>">
  (function () {
    try {
      var p = JSON.parse(localStorage.getItem('ev-accesibilidad')) || {};
      var h = document.documentElement;
      h.dataset.evTexto = p.texto || 'normal';
      h.dataset.evContraste = p.contraste ? 'alto' : 'normal';
      h.dataset.evMovimiento = p.movimiento ? 'reducido' : 'normal';
      h.dataset.evTema = p.oscuro ? 'oscuro' : 'claro';
      h.setAttribute('data-bs-theme', p.oscuro ? 'dark' : 'light');
    } catch (e) {}
  })();
</script>
<link rel="stylesheet" href="<?= e(recurso('vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(recurso('vendor/fontawesome/css/all.min.css')) ?>">
<link rel="stylesheet" href="<?= e(recurso('vendor/animate/animate.min.css')) ?>">
<link rel="stylesheet" href="<?= e(recurso('vendor/aos/aos.css')) ?>">
<link rel="stylesheet" href="<?= e(recurso('css/ecovolt.css')) ?>">
