<?php /** @var array $errores @var array $viejo @var ?array $alerta @var array $flash */ ?>
<a class="ev-volver" href="<?= e(url('/login')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>

<div class="ev-pasos" aria-label="Paso 1 de 3"><span class="hecho"></span><span></span><span></span></div>
<h1 class="form-title">¿Olvidaste tu contraseña?</h1>
<p class="form-subtitle">Escribe el correo de tu cuenta. Te enviaremos un código para crear una contraseña nueva.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<form method="post" action="<?= e(url('/recuperar')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>
  <?= parcial('campo', [
      'nombre' => 'correo', 'tipo' => 'email', 'etiqueta' => 'Correo electrónico', 'icono' => 'fa-envelope',
      'valor' => $viejo['correo'] ?? '', 'error' => $errores['correo'] ?? null,
      'placeholder' => 'nombre@escuela.edu.mx', 'autocomplete' => 'username', 'maxlength' => 50,
      'requerido' => true, 'mensajeRequerido' => 'Ingresa tu correo.',
      'atributos' => 'autofocus autocapitalize="none" spellcheck="false"',
  ]) ?>
  <button type="submit" class="btn btn-ev-primary w-100" data-ev-cargando="Enviando…">
    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviarme el código
  </button>
</form>
