<?php /** @var array{correo: string} $recuperacion @var array $errores @var ?array $alerta @var array $flash */ ?>
<div class="ev-pasos" aria-label="Paso 3 de 3"><span class="hecho"></span><span class="hecho"></span><span class="hecho"></span></div>
<h1 class="form-title">Crea tu nueva contraseña</h1>
<p class="form-subtitle">Cuenta: <strong><?= e($recuperacion['correo']) ?></strong>. Tienes 15 minutos para guardarla.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<form method="post" action="<?= e(url('/recuperar/nueva')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>
  <input type="text" name="usuario" value="<?= e($recuperacion['correo']) ?>" autocomplete="username" hidden>
  <?= parcial('campo', [
      'nombre' => 'contrasenaNueva', 'id' => 'contrasenaNueva', 'etiqueta' => 'Nueva contraseña', 'tipo' => 'password', 'icono' => 'fa-lock',
      'ojo' => true, 'fortaleza' => true, 'error' => $errores['contrasenaNueva'] ?? null, 'autocomplete' => 'new-password',
      'requerido' => true, 'mensajeRequerido' => 'Crea una contraseña.', 'atributos' => 'autofocus',
  ]) ?>
  <?= parcial('campo', [
      'nombre' => 'confirmacion', 'etiqueta' => 'Confirma la contraseña', 'tipo' => 'password', 'icono' => 'fa-lock', 'ojo' => true,
      'confirmar' => 'contrasenaNueva', 'error' => $errores['confirmacion'] ?? null, 'autocomplete' => 'new-password',
      'requerido' => true, 'mensajeRequerido' => 'Vuelve a escribir tu contraseña.',
  ]) ?>
  <button type="submit" class="btn btn-ev-primary w-100" data-ev-cargando="Guardando…">
    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar nueva contraseña
  </button>
</form>
