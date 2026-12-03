<?php
/**
 * Paso 2 de "Solicitar con Google": Google ya dio el correo (y casi siempre el nombre).
 *
 * @var string $correo @var array<string, string> $roles @var bool $nombreDeGoogle (nombre y apellido de Google: no se editan)
 * @var array $errores @var array $viejo @var ?array $alerta @var array $flash
 */
$v = static fn (string $c): string => (string) ($viejo[$c] ?? '');
$err = static fn (string $c): ?string => $errores[$c] ?? null;
?>
<a class="ev-volver" href="<?= e(url('/solicitar-cuenta')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver</a>

<h1 class="form-title">Solicita tu cuenta con Google</h1>
<p class="form-subtitle">Completa tus datos. El administrador de tu escuela revisará tu solicitud y, cuando la acepte,
  entrarás con el botón <strong>Continuar con Google</strong>.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="ev-google-estado mb-3">
  <?= parcial('logo_google') ?>
  <div class="ev-min-0"><p class="mb-0 fw-semibold">Tu cuenta de Google</p><p class="mb-0 ev-texto-chico text-truncate"><?= e($correo) ?></p></div>
  <a class="btn btn-ev-secondary btn-sm ms-auto" href="<?= e(url('/auth/google?para=solicitar')) ?>">Usar otra</a>
</div>

<form method="post" action="<?= e(url('/solicitar-cuenta/google')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>

  <div class="row g-3">
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'icono' => 'fa-user', 'valor' => $v('nombre'), 'error' => $err('nombre'),
          'placeholder' => 'Mario', 'autocomplete' => 'given-name', 'maxlength' => 30, 'requerido' => !$nombreDeGoogle, 'mensajeRequerido' => 'Ingresa tu nombre.',
          'soloLectura' => $nombreDeGoogle, 'ayuda' => $nombreDeGoogle ? 'Se toma de tu cuenta de Google.' : null]) ?>
    </div>
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'apellido', 'etiqueta' => 'Apellido', 'icono' => 'fa-user', 'valor' => $v('apellido'), 'error' => $err('apellido'),
          'placeholder' => 'Reyes', 'autocomplete' => 'family-name', 'maxlength' => 30, 'requerido' => !$nombreDeGoogle, 'mensajeRequerido' => 'Ingresa tu apellido.',
          'soloLectura' => $nombreDeGoogle, 'ayuda' => $nombreDeGoogle ? 'Se toma de tu cuenta de Google.' : null]) ?>
    </div>
    <div class="col-sm-5">
      <?= parcial('campo', ['nombre' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'icono' => 'fa-phone', 'valor' => $v('telefono'),
          'error' => $err('telefono'), 'placeholder' => '7751234567', 'autocomplete' => 'tel', 'maxlength' => 12, 'atributos' => 'inputmode="numeric"', 'requerido' => true, 'mensajeRequerido' => 'Ingresa el teléfono (10 dígitos).']) ?>
    </div>
    <div class="col-sm-7">
      <?= parcial('campo', ['nombre' => 'rol', 'etiqueta' => 'Tu rol en la escuela', 'tipo' => 'select', 'icono' => 'fa-id-badge',
          'opciones' => $roles, 'opcionVacia' => 'Selecciona…', 'valor' => $v('rol'), 'error' => $err('rol'),
          'requerido' => true, 'mensajeRequerido' => 'Selecciona el rol que necesitas.']) ?>
    </div>
    <div class="col-12">
      <?= parcial('campo', ['nombre' => 'claveInstitucion', 'etiqueta' => 'Clave de la institución', 'icono' => 'fa-school', 'valor' => $v('claveInstitucion'),
          'error' => $err('claveInstitucion'), 'placeholder' => 'Ej. ABCD-123', 'maxlength' => 20, 'requerido' => true,
          'mensajeRequerido' => 'Ingresa la clave de tu institución.', 'ayuda' => 'Pídela al administrador de tu escuela.',
          'atributos' => 'autocapitalize="characters" spellcheck="false"']) ?>
    </div>
  </div>

  <button type="submit" class="btn btn-ev-primary w-100 mt-3" data-ev-cargando="Enviando…">
    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviar solicitud
  </button>
</form>

<p class="ev-acceso-enlaces">¿Prefieres correo y contraseña? <a href="<?= e(url('/solicitar-cuenta')) ?>">Solicítala así</a></p>
