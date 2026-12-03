<?php /** @var array{nombre: string, correo: string, rol: string, institucion: string, conGoogle?: bool} $solicitud */ ?>
<div class="ev-exito-icono animate__animated animate__zoomIn"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></div>
<h1 class="form-title">¡Solicitud enviada!</h1>
<p class="form-subtitle">El administrador de tu escuela ya recibió un aviso. Cuando acepte tu solicitud podrás iniciar sesión
  <?= !empty($solicitud['conGoogle']) ? 'con el botón <strong>Continuar con Google</strong>.' : 'con tu correo y tu contraseña.' ?></p>

<dl class="ev-card mt-4 mb-4 py-2">
  <div class="ev-dato"><dt>Nombre</dt><dd><?= e($solicitud['nombre']) ?></dd></div>
  <div class="ev-dato"><dt>Correo electrónico</dt><dd><?= e($solicitud['correo']) ?></dd></div>
  <div class="ev-dato"><dt>Rol solicitado</dt><dd><?= e($solicitud['rol']) ?></dd></div>
  <div class="ev-dato"><dt>Institución</dt><dd><?= e($solicitud['institucion']) ?></dd></div>
</dl>

<a class="btn btn-ev-primary w-100" href="<?= e(url('/login')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>
