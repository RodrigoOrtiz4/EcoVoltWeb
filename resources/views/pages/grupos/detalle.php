<?php
/**
 * Alumnos de un grupo del Docente.
 *
 * @var array $grupo  @var array $errores  @var ?array $alerta  @var array $flash
 *
 */
$g = $grupo;
?>
<a class="ev-volver" href="<?= e(url('/grupos')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a los grupos</a>

<?= parcial('encabezado_pagina', [
    'titulo'    => $g['nombre'],
    'subtitulo' => 'Grado ' . $g['grado'] . ' · ' . count($g['alumnosLista']) . (count($g['alumnosLista']) === 1 ? ' alumno' : ' alumnos'),
    'acciones'  => $g['activo']
        ? '<div class="ev-codigo-grupo ev-codigo-compacto"><span class="ev-codigo-etiqueta">Código</span><span class="ev-codigo-valor">' . e($g['codigo'])
          . '</span><button type="button" class="btn btn-ev-secondary btn-sm btn-icono ev-boton-copiar" data-ev-copiar="' . e($g['codigo'])
          . '" aria-label="Copiar el código" title="Copiar"><i class="fa-regular fa-copy" aria-hidden="true"></i><i class="fa-solid fa-check" aria-hidden="true"></i></button></div>'
        : parcial('insignia', ['texto' => 'Grupo desactivado', 'tono' => 'gray', 'icono' => 'fa-box-archive']),
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
  <?php if ($g['alumnosLista'] === []): ?>
    <?= parcial('estado_vacio', ['icono' => 'fa-user-plus', 'titulo' => 'Todavía no hay alumnos',
        'mensaje' => $g['activo'] ? 'Comparte el código ' . $g['codigo'] . ': cada alumno lo escribe en la app al crear su cuenta.' : 'Activa el grupo para que su código vuelva a funcionar.']) ?>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover ev-table">
      <thead><tr><th scope="col">Alumno</th><th scope="col" class="text-center">Puntos</th><th scope="col" class="text-center">Lecciones</th><th scope="col" class="text-center">Retos</th><th scope="col">En el grupo desde</th><th scope="col" class="ev-col-acciones"><span class="visually-hidden">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($g['alumnosLista'] as $a): ?>
        <tr>
          <td>
            <div class="ev-persona">
              <span class="ev-avatar"><?= e(iniciales($a['nombre'])) ?></span>
              <span class="ev-min-0"><span class="ev-persona-nombre d-block"><?= e($a['nombre']) ?></span><span class="ev-persona-sub d-block"><?= e($a['correo']) ?></span></span>
            </div>
          </td>
          <td class="text-center fw-semibold"><?= (int) $a['puntos'] ?></td>
          <td class="text-center"><?= (int) $a['sesiones'] ?></td>
          <td class="text-center"><?= (int) $a['retos'] ?></td>
          <td class="text-nowrap"><?= e(fecha_dia($a['desde'])) ?></td>
          <td class="ev-col-acciones">
            <button type="button" class="btn btn-ev-secondary btn-sm text-danger" data-ev-confirmar-accion="modal-quitar"
                    data-ev-accion="<?= e(url('/grupos/' . $g['id'] . '/alumnos/' . $a['id'] . '/quitar')) ?>"
                    data-ev-titulo="¿Sacar a <?= e($a['nombre']) ?> del grupo?"
                    data-ev-mensaje="Dejará de ver los cursos del grupo. Conserva sus puntos y puede volver a unirse con el código."
                    data-ev-boton="Sí, sacar del grupo"><i class="fa-solid fa-user-minus" aria-hidden="true"></i> Sacar del grupo</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?= parcial('modal_confirmar', ['id' => 'modal-quitar', 'variante' => 'danger', 'icono' => 'fa-user-minus', 'iconoBoton' => 'fa-user-minus', 'boton' => 'Sí, sacar del grupo']) ?>
