<?php /** @var list<array> $solicitudes @var array<string, string> $roles @var ?array $alerta @var array $flash */ ?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Solicitudes de cuenta',
    'subtitulo' => 'Personal que pidió acceso con la clave de tu institución. Revisa que lo conozcas antes de aceptar.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($solicitudes === []): ?>
  <div class="ev-card">
    <?= parcial('estado_vacio', ['icono' => 'fa-inbox', 'titulo' => 'No hay solicitudes por revisar', 'mensaje' => 'Cuando alguien solicite una cuenta aparecerá aquí.']) ?>
  </div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($solicitudes as $i => $s): $nombre = trim($s['nombre'] . ' ' . $s['apellido']); ?>
  <div class="col-lg-6">
    <article class="ev-card h-100 d-flex flex-column" data-aos="fade-up" data-aos-delay="<?= min(300, $i * 60) ?>">
      <div class="ev-persona mb-3">
        <span class="ev-avatar"><?= e(iniciales($s['nombre'], $s['apellido'])) ?></span>
        <span class="ev-min-0 flex-fill">
          <span class="ev-persona-nombre d-block"><?= e($nombre) ?></span>
          <span class="ev-persona-sub d-block"><?= e($s['correo']) ?></span>
        </span>
        <?= parcial('insignia', ['texto' => 'Pendiente', 'tono' => 'amber', 'icono' => 'fa-clock']) ?>
      </div>
      <dl class="mb-3">
        <div class="ev-dato"><dt>Rol solicitado</dt><dd><?= e($s['rolEtiqueta']) ?></dd></div>
        <div class="ev-dato"><dt>Teléfono</dt><dd><?= e($s['telefono'] ?? '—') ?></dd></div>
        <div class="ev-dato"><dt>Enviada</dt><dd><?= e(fecha_local($s['creadoEn'], true)) ?></dd></div>
      </dl>
      <form class="mt-auto" method="post" action="<?= e(url('/usuarios/' . $s['id'] . '/aceptar')) ?>" data-ev-formulario>
        <?= campo_csrf() ?>
        <?= parcial('campo', ['nombre' => 'rol', 'id' => 'rol-' . $s['id'], 'etiqueta' => 'Rol que tendrá', 'tipo' => 'select', 'icono' => 'fa-id-badge',
            'opciones' => $roles, 'valor' => $s['rol'], 'sinOpcional' => true]) ?>
        <div class="d-flex gap-2 flex-wrap">
          <button type="button" class="btn btn-ev-secondary flex-fill" data-ev-confirmar-accion="modal-rechazar"
                  data-ev-accion="<?= e(url('/usuarios/' . $s['id'] . '/rechazar')) ?>"
                  data-ev-titulo="¿Rechazar la solicitud de <?= e($nombre) ?>?"
                  data-ev-mensaje="No podrá iniciar sesión con esta cuenta. Si fue un error, tendrá que enviar una solicitud nueva con otro correo.">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i> Rechazar
          </button>
          <button type="submit" class="btn btn-ev-primary flex-fill" data-ev-cargando="Aceptando…">
            <i class="fa-solid fa-check" aria-hidden="true"></i> Aceptar solicitud
          </button>
        </div>
      </form>
    </article>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?= parcial('modal_confirmar', ['id' => 'modal-rechazar', 'variante' => 'danger', 'icono' => 'fa-user-xmark', 'iconoBoton' => 'fa-xmark', 'boton' => 'Sí, rechazar']) ?>
