<?php /** @var array $errores @var array $viejo @var ?array $alerta @var array $flash @var bool $google */ ?>
<a class="ev-volver" href="<?= e(url('/')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a la página principal</a>

<h1 class="form-title">Inicia sesión</h1>
<p class="form-subtitle">Ingresa con tu correo electrónico.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<form method="post" action="<?= e(url('/login')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>

  <?= parcial('campo', [
      'nombre' => 'correo', 'tipo' => 'email', 'etiqueta' => 'Correo electrónico', 'icono' => 'fa-envelope',
      'valor' => $viejo['correo'] ?? '', 'error' => $errores['correo'] ?? null,
      'placeholder' => 'nombre@escuela.edu.mx', 'autocomplete' => 'username', 'maxlength' => 50,
      'requerido' => true, 'mensajeRequerido' => 'Ingresa tu correo.',
      'atributos' => 'autofocus autocapitalize="none" spellcheck="false"',
  ]) ?>

  <?= parcial('campo', [
      'nombre' => 'contrasena', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'icono' => 'fa-lock', 'ojo' => true,
      'error' => $errores['contrasena'] ?? null, 'placeholder' => '••••••••', 'autocomplete' => 'current-password',
      'requerido' => true, 'mensajeRequerido' => 'Ingresa tu contraseña.',
  ]) ?>

  <div class="d-flex justify-content-end mb-3">
    <a class="ev-texto-chico fw-semibold" href="<?= e(url('/recuperar')) ?>">¿Olvidaste tu contraseña?</a>
  </div>

  <button type="submit" class="btn btn-ev-primary w-100" data-ev-cargando="Entrando…">
    <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Iniciar sesión
  </button>
</form>

<?php if (!empty($google)): ?>
  <div class="ev-separador-o"><span>o</span></div>
  <a class="btn btn-ev-secondary w-100 ev-btn-google" href="<?= e(url('/auth/google')) ?>">
    <?= parcial('logo_google') ?> Continuar con Google
  </a>
<?php endif; ?>

<p class="ev-acceso-enlaces">¿Eres docente o parte del personal y no tienes cuenta?<br>
  <a href="<?= e(url('/solicitar-cuenta')) ?>">Solicita tu cuenta</a></p>
