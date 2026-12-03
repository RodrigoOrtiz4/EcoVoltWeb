<?php
/**
 * Grupos del Docente: código de acceso para que los alumnos se unan desde la app móvil.
 *
 * @var list<array> $grupos  @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 * @var ?string $modalAccion
 */
$activos = array_values(array_filter($grupos, static fn (array $g): bool => $g['activo']));
$inactivos = array_values(array_filter($grupos, static fn (array $g): bool => !$g['activo']));
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Grupos',
    'subtitulo' => 'Comparte el código de cada grupo: los alumnos lo escriben en la app para unirse.',
    'acciones'  => '<button type="button" class="btn btn-ev-primary" data-ev-modal-formulario="modal-grupo" data-ev-accion="' . e(url('/grupos'))
        . '" data-titulo-modal="Nuevo grupo" data-nombre="" data-grado=""><i class="fa-solid fa-plus" aria-hidden="true"></i> Nuevo grupo</button>',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?>

<?php if ($grupos === []): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-people-group', 'titulo' => 'Aún no tienes grupos', 'mensaje' => 'Crea tu primer grupo con el botón "Nuevo grupo".']) ?></div>
<?php else: ?>
<div class="row g-3">
  <?php foreach (array_merge($activos, $inactivos) as $i => $g): ?>
    <div class="col-md-6 col-xl-4">
      <article class="ev-card ev-grupo h-100<?= $g['activo'] ? '' : ' ev-grupo-inactivo' ?>" data-aos="fade-up" data-aos-delay="<?= min(300, $i * 50) ?>">
        <div class="d-flex align-items-start justify-content-between gap-2">
          <div class="ev-min-0">
            <h2 class="ev-grupo-nombre"><?= e($g['nombre']) ?></h2>
            <p class="page-subtitulo mb-0">Grado <?= e($g['grado']) ?> · <?= (int) $g['alumnos'] ?> <?= (int) $g['alumnos'] === 1 ? 'alumno' : 'alumnos' ?></p>
          </div>
          <div class="dropdown">
            <button class="btn btn-ev-secondary btn-sm btn-icono" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones para <?= e($g['nombre']) ?>">
              <i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(url('/grupos/' . $g['id'])) ?>"><i class="fa-solid fa-users" aria-hidden="true"></i>Ver alumnos</a></li>
              <li><button type="button" class="dropdown-item" data-ev-modal-formulario="modal-grupo" data-ev-accion="<?= e(url('/grupos/' . $g['id'] . '/editar')) ?>"
                      data-titulo-modal="Editar <?= e($g['nombre']) ?>" data-nombre="<?= e($g['nombre']) ?>" data-grado="<?= e($g['grado']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i>Editar</button></li>
              <?php if ($g['activo']): ?>
              <li><button type="button" class="dropdown-item" data-ev-confirmar-accion="modal-codigo" data-ev-accion="<?= e(url('/grupos/' . $g['id'] . '/codigo')) ?>"
                      data-ev-titulo="¿Generar un código nuevo para <?= e($g['nombre']) ?>?"
                      data-ev-mensaje="El código <?= e($g['codigo']) ?> dejará de funcionar. Los alumnos que ya están en el grupo no se ven afectados."
                      data-ev-boton="Sí, generar código"><i class="fa-solid fa-rotate" aria-hidden="true"></i>Generar código nuevo</button></li>
              <li><hr class="dropdown-divider"></li>
              <li><button type="button" class="dropdown-item text-danger" data-ev-confirmar-accion="modal-desactivar" data-ev-accion="<?= e(url('/grupos/' . $g['id'] . '/activo')) ?>"
                      data-ev-valor="no" data-ev-titulo="¿Desactivar <?= e($g['nombre']) ?>?"
                      data-ev-mensaje="Su código dejará de funcionar y sus alumnos ya no verán los cursos del grupo. Puedes volver a activarlo cuando quieras."
                      data-ev-boton="Sí, desactivar"><i class="fa-solid fa-box-archive" aria-hidden="true"></i>Desactivar grupo</button></li>
              <?php else: ?>
              <li><button type="button" class="dropdown-item" data-ev-confirmar-accion="modal-activar" data-ev-accion="<?= e(url('/grupos/' . $g['id'] . '/activo')) ?>"
                      data-ev-valor="si" data-ev-titulo="¿Activar <?= e($g['nombre']) ?>?" data-ev-mensaje="Su código volverá a funcionar."
                      data-ev-boton="Sí, activar"><i class="fa-solid fa-box-open" aria-hidden="true"></i>Activar grupo</button></li>
              <?php endif; ?>
            </ul>
          </div>
        </div>

        <?php if ($g['activo']): ?>
          <div class="ev-codigo-grupo">
            <span class="ev-codigo-etiqueta">Código de acceso</span>
            <span class="ev-codigo-valor"><?= e($g['codigo']) ?></span>
            <button type="button" class="btn btn-ev-secondary btn-sm btn-icono ev-boton-copiar" data-ev-copiar="<?= e($g['codigo']) ?>" aria-label="Copiar el código <?= e($g['codigo']) ?>" title="Copiar">
              <i class="fa-regular fa-copy" aria-hidden="true"></i><i class="fa-solid fa-check" aria-hidden="true"></i></button>
          </div>
        <?php else: ?>
          <p class="ev-grupo-aviso"><i class="fa-solid fa-box-archive" aria-hidden="true"></i> Grupo desactivado: su código no funciona.</p>
        <?php endif; ?>

        <a class="btn btn-ev-texto btn-sm mt-auto align-self-start" href="<?= e(url('/grupos/' . $g['id'])) ?>">Ver alumnos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
      </article>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?= parcial('modal_confirmar', ['id' => 'modal-codigo', 'variante' => 'primary', 'icono' => 'fa-rotate', 'iconoBoton' => 'fa-rotate', 'boton' => 'Sí, generar código']) ?>
<?= parcial('modal_confirmar', ['id' => 'modal-desactivar', 'variante' => 'danger', 'icono' => 'fa-box-archive', 'iconoBoton' => 'fa-box-archive', 'campoValor' => 'activo', 'boton' => 'Sí, desactivar']) ?>
<?= parcial('modal_confirmar', ['id' => 'modal-activar', 'variante' => 'primary', 'icono' => 'fa-box-open', 'iconoBoton' => 'fa-box-open', 'campoValor' => 'activo', 'boton' => 'Sí, activar']) ?>

<!-- Crear o editar grupo -->
<div class="modal fade" id="modal-grupo" tabindex="-1" aria-labelledby="modal-grupo-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e($modalAccion ?? url('/grupos')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="modal-header">
        <h2 class="modal-title" id="modal-grupo-titulo" data-ev-rellenar="tituloModal"><?= e(!empty($viejo) && ($modalAccion ?? '') !== url('/grupos') ? 'Editar grupo' : 'Nuevo grupo') ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <?= parcial('campo', ['nombre' => 'nombre', 'id' => 'grupo-nombre', 'etiqueta' => 'Nombre del grupo', 'icono' => 'fa-people-group', 'valor' => $viejo['nombre'] ?? '',
            'error' => $errores['nombre'] ?? null, 'maxlength' => 40, 'requerido' => true, 'mensajeRequerido' => 'Escribe el nombre del grupo.',
            'placeholder' => 'Ej. 4° B', 'atributos' => 'data-ev-rellenar="nombre"']) ?>
        <?= parcial('campo', ['nombre' => 'grado', 'id' => 'grupo-grado', 'etiqueta' => 'Grado', 'icono' => 'fa-layer-group', 'valor' => $viejo['grado'] ?? '',
            'error' => $errores['grado'] ?? null, 'maxlength' => 20, 'requerido' => true, 'mensajeRequerido' => 'Escribe el grado.',
            'placeholder' => 'Ej. 4°', 'atributos' => 'data-ev-rellenar="grado"']) ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar grupo</button>
      </div>
    </form>
  </div>
</div>
