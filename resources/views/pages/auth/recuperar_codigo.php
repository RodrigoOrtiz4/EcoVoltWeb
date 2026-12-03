<?php /** @var array{correo: string} $recuperacion @var array $errores @var ?array $alerta @var array $flash */ ?>
<a class="ev-volver" href="<?= e(url('/recuperar')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Usar otro correo</a>

<div class="ev-pasos" aria-label="Paso 2 de 3"><span class="hecho"></span><span class="hecho"></span><span></span></div>
<h1 class="form-title">Revisa tu correo</h1>
<p class="form-subtitle">Si <strong><?= e($recuperacion['correo']) ?></strong> tiene una cuenta en EcoVolt, le enviamos un código de 6 dígitos.
  Vence en 15 minutos. Si no lo ves, revisa la carpeta de spam.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<form method="post" action="<?= e(url('/recuperar/codigo')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>
  <?= parcial('campo', [
      'nombre' => 'codigo', 'etiqueta' => 'Código', 'icono' => 'fa-hashtag',
      'error' => $errores['codigo'] ?? null, 'maxlength' => 6, 'placeholder' => '000000', 'autocomplete' => 'one-time-code',
      'requerido' => true, 'mensajeRequerido' => 'Escribe el código de 6 dígitos.',
      'atributos' => 'autofocus inputmode="numeric" pattern="[0-9]{6}"',
  ]) ?>
  <button type="submit" class="btn btn-ev-primary w-100" data-ev-cargando="Verificando…">
    <i class="fa-solid fa-check" aria-hidden="true"></i> Continuar
  </button>
</form>

<div class="ev-acceso-enlaces">
  <form method="post" action="<?= e(url('/recuperar/reenviar')) ?>">
    <?= campo_csrf() ?>
    ¿No te llegó? <button type="submit" class="btn btn-link p-0 fw-semibold align-baseline">Enviar otro código</button>
  </form>
</div>
