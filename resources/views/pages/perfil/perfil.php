<?php
/**
 * @var array $usuario @var ?string $formulario
 * @var array $errores @var array $viejo @var ?array $alerta @var array $flash @var bool $google
 */
$err = static fn (string $f, string $c): ?string => $formulario === $f ? ($errores[$c] ?? null) : null;
$alertaDe = static fn (string $f): ?array => $formulario === $f ? $alerta : null;
$valor = static fn (string $c): string => (string) ($formulario === 'datos' ? ($viejo[$c] ?? '') : ($usuario[$c] ?? ''));
// Cuenta creada con Google (migración 013): no tiene contraseña hasta que la crea con un código
$conContrasena = (bool) ($usuario['tieneContrasena'] ?? true);
// Cuenta creada con Google (migración 015): el nombre y el apellido son los de Google y no se editan
$nombreDeGoogle = (bool) ($usuario['nombreDeGoogle'] ?? false);
$ayudaGoogle = $nombreDeGoogle ? 'Se toma de tu cuenta de Google.' : null;
?>
<div class="ev-columna-unica">
<?= parcial('encabezado_pagina', ['titulo' => 'Mi perfil', 'subtitulo' => $conContrasena ? 'Tus datos, tu cuenta de Google y tu contraseña.' : 'Tus datos y tu cuenta de Google.']) ?>

<?= parcial('alerta_formulario', ['alerta' => null, 'flash' => $flash]) ?>
</div>

<div class="ev-columna-unica d-grid gap-4">
    <!-- Resumen de la cuenta -->
    <section class="ev-card" data-aos="fade-up">
      <div class="ev-perfil-cabecera">
        <div class="ev-avatar ev-avatar-grande"><?= e(iniciales((string) ($usuario['nombre'] ?? ''), (string) ($usuario['apellido'] ?? ''))) ?></div>
        <div class="ev-min-0">
          <p class="chart-titulo mb-1"><?= e(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellido'] ?? '')) ?></p>
          <?= parcial('insignia', ['texto' => $usuario['rolEtiqueta'] ?? '', 'tono' => 'success', 'icono' => 'fa-id-badge']) ?>
        </div>
      </div>
      <dl class="ev-perfil-datos">
        <div><dt>Correo electrónico</dt><dd><?= e($usuario['correo'] ?? '') ?></dd></div>
        <div><dt>Institución</dt><dd><?= e($usuario['institucion']['nombre'] ?? '') ?></dd></div>
        <div><dt>Inicias sesión con</dt><dd><?= !$conContrasena ? 'Google' : (!empty($usuario['googleCorreo']) ? 'Contraseña o Google' : 'Contraseña') ?></dd></div>
      </dl>
    </section>

    <!-- Datos personales -->
    <section class="ev-card" data-aos="fade-up" data-aos-delay="60" id="datos">
      <div class="ev-card-encabezado"><div><h2 class="chart-titulo">Datos personales</h2><p class="page-subtitulo">Así te verán los demás en EcoVolt.</p></div></div>
      <?= parcial('alerta_formulario', ['alerta' => $alertaDe('datos'), 'flash' => []]) ?>
      <form method="post" action="<?= e(url('/perfil/datos')) ?>" novalidate data-ev-formulario>
        <?= campo_csrf() ?>
        <div class="row g-3">
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'nombre', 'id' => 'perfil-nombre', 'etiqueta' => 'Nombre', 'icono' => 'fa-user', 'valor' => $nombreDeGoogle ? (string) $usuario['nombre'] : $valor('nombre'),
              'error' => $err('datos', 'nombre'), 'maxlength' => 30, 'requerido' => !$nombreDeGoogle, 'soloLectura' => $nombreDeGoogle, 'ayuda' => $ayudaGoogle, 'mensajeRequerido' => 'Ingresa tu nombre.', 'autocomplete' => 'given-name']) ?></div>
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'apellido', 'id' => 'perfil-apellido', 'etiqueta' => 'Apellido', 'icono' => 'fa-user', 'valor' => $nombreDeGoogle ? (string) $usuario['apellido'] : $valor('apellido'),
              'error' => $err('datos', 'apellido'), 'maxlength' => 30, 'requerido' => !$nombreDeGoogle, 'soloLectura' => $nombreDeGoogle, 'ayuda' => $ayudaGoogle, 'mensajeRequerido' => 'Ingresa tu apellido.', 'autocomplete' => 'family-name']) ?></div>
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'telefono', 'id' => 'perfil-telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'icono' => 'fa-phone',
              'valor' => $valor('telefono'), 'error' => $err('datos', 'telefono'), 'maxlength' => 12, 'atributos' => 'inputmode="numeric"', 'autocomplete' => 'tel', 'requerido' => true, 'mensajeRequerido' => 'Ingresa el teléfono (10 dígitos).']) ?></div>
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'correo_info', 'id' => 'perfil-correo', 'etiqueta' => 'Correo electrónico', 'icono' => 'fa-envelope',
              'valor' => $usuario['correo'] ?? '', 'soloLectura' => true, 'ayuda' => !$conContrasena ? 'Es el de tu cuenta de Google.' : null]) ?></div>
        </div>
        <div class="ev-card-pie"><button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button></div>
      </form>
    </section>

    <!-- Cuenta de Google (migración 012) -->
    <?php if (!empty($google) || !empty($usuario['googleCorreo'])): ?>
    <section class="ev-card" data-aos="fade-up" data-aos-delay="90" id="google">
      <div class="ev-card-encabezado"><div><h2 class="chart-titulo">Cuenta de Google</h2>
        <p class="page-subtitulo">Entra a EcoVolt con tu cuenta de Google, sin escribir tu contraseña.</p></div></div>
      <div class="ev-google-estado">
        <?= parcial('logo_google') ?>
        <?php if (!empty($usuario['googleCorreo'])): ?>
          <div class="ev-min-0"><p class="mb-0 fw-semibold">Vinculada</p><p class="mb-0 ev-texto-chico text-truncate"><?= e($usuario['googleCorreo']) ?></p></div>
          <?php if ($conContrasena): ?>
          <form method="post" action="<?= e(url('/perfil/google/desvincular')) ?>" class="ms-auto">
            <?= campo_csrf() ?>
            <button type="submit" class="btn btn-ev-secondary" data-ev-cargando="Desvinculando…"><i class="fa-solid fa-link-slash" aria-hidden="true"></i> Desvincular</button>
          </form>
          <?php endif; ?>
        <?php else: ?>
          <div class="ev-min-0"><p class="mb-0 fw-semibold">Sin vincular</p>
            <p class="mb-0 ev-texto-chico">Si tu cuenta de Google usa el mismo correo que EcoVolt, no hace falta: entra directo con Google.</p></div>
          <a class="btn btn-ev-secondary ms-auto" href="<?= e(url('/auth/google?para=vincular')) ?>"><i class="fa-solid fa-link" aria-hidden="true"></i> Vincular</a>
        <?php endif; ?>
      </div>
      <?php if (!$conContrasena && !empty($usuario['googleCorreo'])): ?>
        <p class="ev-texto-chico mt-3 mb-0">Es tu única forma de entrar, por eso no se puede desvincular. Si algún día creas una contraseña, podrás hacerlo.</p>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Contraseña -->
    <?php if ($conContrasena): ?>
    <section class="ev-card" data-aos="fade-up" data-aos-delay="120" id="contrasena">
      <div class="ev-card-encabezado"><div><h2 class="chart-titulo">Cambiar contraseña</h2><p class="page-subtitulo">Al cambiarla se cierran tus otras sesiones abiertas.</p></div></div>
      <?= parcial('alerta_formulario', ['alerta' => $alertaDe('contrasena'), 'flash' => []]) ?>
      <form method="post" action="<?= e(url('/perfil/contrasena')) ?>" novalidate data-ev-formulario>
        <?= campo_csrf() ?>
        <input type="text" name="usuario" value="<?= e($usuario['correo'] ?? '') ?>" autocomplete="username" hidden>
        <?= parcial('campo', ['nombre' => 'contrasenaActual', 'id' => 'perfil-actual', 'etiqueta' => 'Contraseña actual', 'tipo' => 'password', 'icono' => 'fa-lock', 'ojo' => true,
            'error' => $err('contrasena', 'contrasenaActual'), 'autocomplete' => 'current-password', 'requerido' => true, 'mensajeRequerido' => 'Ingresa tu contraseña actual.']) ?>
        <div class="row g-3">
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'contrasenaNueva', 'id' => 'perfil-nueva', 'etiqueta' => 'Nueva contraseña', 'tipo' => 'password', 'icono' => 'fa-lock',
              'ojo' => true, 'fortaleza' => true, 'error' => $err('contrasena', 'contrasenaNueva'), 'autocomplete' => 'new-password', 'requerido' => true, 'mensajeRequerido' => 'Crea una contraseña.']) ?></div>
          <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'confirmacion', 'id' => 'perfil-confirmacion', 'etiqueta' => 'Confirma la nueva contraseña', 'tipo' => 'password', 'icono' => 'fa-lock',
              'ojo' => true, 'confirmar' => 'perfil-nueva', 'error' => $err('contrasena', 'confirmacion'), 'autocomplete' => 'new-password', 'requerido' => true,
              'mensajeRequerido' => 'Vuelve a escribir la contraseña.']) ?></div>
        </div>
        <div class="ev-card-pie"><button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-key" aria-hidden="true"></i> Cambiar contraseña</button></div>
      </form>
    </section>

    <?php else: ?>
    <section class="ev-card" data-aos="fade-up" data-aos-delay="120" id="contrasena">
      <div class="ev-card-encabezado"><div><h2 class="chart-titulo">Contraseña</h2><p class="page-subtitulo">Tu cuenta se creó con Google.</p></div></div>
      <div class="ev-alert ev-alert-info mb-0" role="status">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <p>Tu cuenta no tiene contraseña: entras con Google. Por eso aquí no puedes cambiar ni restablecer una contraseña.
          Si necesitas una (por ejemplo, para la app de escritorio), cierra sesión y usa <strong>«¿Olvidaste tu contraseña?»</strong>:
          es la única forma de crearla, con un código que te enviamos a tu correo.</p>
      </div>
    </section>
    <?php endif; ?>
  </div>
