<?php
/**
 * @var array $errores @var array $viejo @var ?array $alerta @var array $flash
 * @var array<string, string> $roles @var bool $google
 */
$v = static fn (string $c): string => (string) ($viejo[$c] ?? '');
$err = static fn (string $c): ?string => $errores[$c] ?? null;
?>
<a class="ev-volver" href="<?= e(url('/login')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>

<h1 class="form-title">Solicita tu cuenta</h1>
<p class="form-subtitle">El administrador de tu escuela revisará tu solicitud. Cuando la acepte podrás iniciar sesión.</p>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if (!empty($google)): ?>
  <a class="btn btn-ev-secondary w-100 ev-btn-google" href="<?= e(url('/auth/google?para=solicitar')) ?>">
    <?= parcial('logo_google') ?> Solicitar con Google
  </a>
  <p class="ev-texto-chico text-center mt-2 mb-0">Entrarás con tu cuenta de Google, sin crear una contraseña.</p>
  <div class="ev-separador-o"><span>o con tu correo</span></div>
<?php endif; ?>

<form method="post" action="<?= e(url('/solicitar-cuenta')) ?>" novalidate data-ev-formulario>
  <?= campo_csrf() ?>

  <div class="row g-3">
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'icono' => 'fa-user', 'valor' => $v('nombre'), 'error' => $err('nombre'),
          'placeholder' => 'Mario', 'autocomplete' => 'given-name', 'maxlength' => 30, 'requerido' => true, 'mensajeRequerido' => 'Ingresa tu nombre.']) ?>
    </div>
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'apellido', 'etiqueta' => 'Apellido', 'icono' => 'fa-user', 'valor' => $v('apellido'), 'error' => $err('apellido'),
          'placeholder' => 'Reyes', 'autocomplete' => 'family-name', 'maxlength' => 30, 'requerido' => true, 'mensajeRequerido' => 'Ingresa tu apellido.']) ?>
    </div>
    <div class="col-sm-7">
      <?= parcial('campo', ['nombre' => 'correo', 'tipo' => 'email', 'etiqueta' => 'Correo electrónico', 'icono' => 'fa-envelope', 'valor' => $v('correo'),
          'error' => $err('correo'), 'placeholder' => 'nombre@escuela.edu.mx', 'autocomplete' => 'username', 'maxlength' => 50,
          'requerido' => true, 'mensajeRequerido' => 'Ingresa tu correo.',
          'ayuda' => 'Usuario: 4 a 30 caracteres, letras, números, punto o guion.', 'atributos' => 'autocapitalize="none" spellcheck="false"']) ?>
    </div>
    <div class="col-sm-5">
      <?= parcial('campo', ['nombre' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'icono' => 'fa-phone', 'valor' => $v('telefono'),
          'error' => $err('telefono'), 'placeholder' => '7751234567', 'autocomplete' => 'tel', 'maxlength' => 12, 'atributos' => 'inputmode="numeric"', 'requerido' => true, 'mensajeRequerido' => 'Ingresa el teléfono (10 dígitos).']) ?>
    </div>
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'rol', 'etiqueta' => 'Tu rol en la escuela', 'tipo' => 'select', 'icono' => 'fa-id-badge',
          'opciones' => $roles, 'opcionVacia' => 'Selecciona…', 'valor' => $v('rol'), 'error' => $err('rol'),
          'requerido' => true, 'mensajeRequerido' => 'Selecciona el rol que necesitas.']) ?>
    </div>
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'claveInstitucion', 'etiqueta' => 'Clave de la institución', 'icono' => 'fa-school', 'valor' => $v('claveInstitucion'),
          'error' => $err('claveInstitucion'), 'placeholder' => 'Ej. ABCD-123', 'maxlength' => 20, 'requerido' => true,
          'mensajeRequerido' => 'Ingresa la clave de tu institución.', 'ayuda' => 'Pídela al administrador de tu escuela.',
          'atributos' => 'autocapitalize="characters" spellcheck="false"']) ?>
    </div>
  </div>

  <hr class="ev-separador">

  <div class="row g-3">
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'contrasena', 'id' => 'contrasena', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'icono' => 'fa-lock', 'ojo' => true,
          'fortaleza' => true, 'error' => $err('contrasena'), 'autocomplete' => 'new-password', 'requerido' => true, 'mensajeRequerido' => 'Crea una contraseña.']) ?>
    </div>
    <div class="col-sm-6">
      <?= parcial('campo', ['nombre' => 'confirmacion', 'etiqueta' => 'Confirma tu contraseña', 'tipo' => 'password', 'icono' => 'fa-lock', 'ojo' => true,
          'confirmar' => 'contrasena', 'error' => $err('confirmacion'), 'autocomplete' => 'new-password', 'requerido' => true,
          'mensajeRequerido' => 'Vuelve a escribir tu contraseña.']) ?>
    </div>
  </div>

  <button type="submit" class="btn btn-ev-primary w-100 mt-2" data-ev-cargando="Enviando…">
    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviar solicitud
  </button>
</form>

<p class="ev-acceso-enlaces">¿Ya tienes cuenta? <a href="<?= e(url('/login')) ?>">Inicia sesión</a></p>
