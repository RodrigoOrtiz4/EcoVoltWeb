<?php
/**
 * Una lección (migración 010): título, resumen, contenido en bloques (texto, nota, lista e
 * imagen) y una pregunta rápida de repaso opcional. El editor de bloques es js/leccion.js;
 * guarda todo en el campo "bloques" (JSON) al enviar el formulario.
 *
 * @var array $leccion  @var ?string $formulario  @var ?string $modal
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
$l = $leccion;
$editable = $l['editable'];
$base = '/cursos/' . $l['curso']['id'] . '/lecciones/' . $l['id'];
$conErrores = $formulario === 'leccion';
$valores = $conErrores ? $viejo : $l;
$bloques = $conErrores ? ($viejo['bloques'] ?? []) : $l['bloques'];
$enModal = !empty($modal) && $modal === 'modal-pregunta';
$errorLeccion = static fn (string $c): ?string => $conErrores ? ($errores[$c] ?? null) : null;
?>
<?php if (!$editable): ?><div class="ev-pagina-angosta"><?php /* publicada: solo se lee, sin espacio vacío a la derecha */ ?><?php endif; ?>
<a class="ev-volver" href="<?= e(url('/cursos/' . $l['curso']['id'])) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a <?= e($l['curso']['titulo']) ?></a>

<header class="ev-encabezado-pagina">
  <div>
    <p class="ev-sobretitulo">Lección <?= (int) $l['numero'] ?> de <?= (int) $l['totalLecciones'] ?></p>
    <h1 class="page-titulo"><?= e($l['titulo']) ?></h1>
    <p class="page-subtitulo"><?= $editable ? 'Arma la lección con bloques. Tus alumnos la leen en el celular, en este mismo orden.'
        : 'El curso está publicado: esta lección ya no se edita.' ?>
      <?php if ($l['bloques'] !== []): ?><span class="text-nowrap"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= (int) $l['minutos'] ?> min de lectura</span><?php endif; ?></p>
  </div>
  <div class="ev-acciones">
    <button type="button" class="btn btn-ev-primary" data-bs-toggle="modal" data-bs-target="#modal-inmersiva" data-ev-inmersiva-abrir
            title="Así la ve y la escucha el alumno en la app"><i class="fa-solid fa-volume-high" aria-hidden="true"></i> Escuchar como el alumno</button>
    <?php if ($editable): ?>
    <button type="button" class="btn btn-ev-secondary" data-ev-confirmar-accion="modal-eliminar" data-ev-accion="<?= e(url($base . '/eliminar')) ?>"
            data-ev-titulo="¿Eliminar la lección <?= (int) $l['numero'] ?>?" data-ev-mensaje="Se borran su contenido y su pregunta rápida. No se puede deshacer."
            data-ev-boton="Sí, eliminar"><i class="fa-solid fa-trash" aria-hidden="true"></i> Eliminar lección</button>
    <?php endif; ?>
  </div>
</header>

<?= parcial('alerta_formulario', ['alerta' => $enModal ? null : $alerta, 'flash' => $flash]) ?>

<div class="d-grid gap-4">
<?php if ($editable): ?>
  <form id="form-leccion" class="d-grid gap-4" method="post" action="<?= e(url($base)) ?>" novalidate data-ev-formulario data-ev-editor-leccion>
    <?= campo_csrf() ?>
    <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-datos">
      <h2 class="chart-titulo mb-3" id="titulo-datos">Datos de la lección</h2>
      <div class="row g-3">
        <div class="col-md-5">
          <?= parcial('campo', ['nombre' => 'titulo', 'id' => 'leccion-titulo', 'etiqueta' => 'Título', 'icono' => 'fa-heading', 'valor' => (string) ($valores['titulo'] ?? ''),
              'error' => $errorLeccion('titulo'), 'maxlength' => 100, 'requerido' => true, 'mensajeRequerido' => 'Escribe el título de la lección.']) ?>
        </div>
        <div class="col-md-7">
          <?= parcial('campo', ['nombre' => 'resumen', 'id' => 'leccion-resumen', 'etiqueta' => 'Resumen', 'icono' => 'fa-align-left', 'valor' => (string) ($valores['resumen'] ?? ''),
              'error' => $errorLeccion('resumen'), 'maxlength' => 150, 'placeholder' => 'Ej. Incandescente, fluorescente y LED.']) ?>
        </div>
      </div>
    </section>

    <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-contenido">
      <h2 class="chart-titulo mb-1" id="titulo-contenido">Contenido</h2>
      <p class="page-subtitulo mb-3">Usa frases cortas: los alumnos tienen de 6 a 12 años. Combina texto con notas, listas e imágenes para que sea fácil de leer.</p>
      <?php if ($errorLeccion('bloques')): ?>
        <div class="ev-alert ev-alert-danger mb-3" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><div><p class="mb-0"><?= e($errorLeccion('bloques')) ?></p></div></div>
      <?php endif; ?>
      <?php $bloqueConError = preg_match('/^Bloque (\d+):/', (string) $errorLeccion('bloques'), $m) === 1 ? (int) $m[1] : 0; ?>
      <div class="ev-editor-bloques" data-ev-editor-bloques data-ev-bloque-error="<?= $bloqueConError ?>" data-ev-subir="<?= e(url($base . '/imagenes')) ?>" data-ev-imagenes="<?= e(url('/cursos/imagenes/')) ?>">
        <ol class="ev-bloques-lista" data-ev-bloques-lista aria-label="Bloques de la lección"></ol>
        <div class="ev-bloques-agregar">
          <span class="ev-persona-sub">Agregar bloque:</span>
          <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-agregar-bloque="texto"><i class="fa-solid fa-paragraph" aria-hidden="true"></i> Texto</button>
          <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-agregar-bloque="nota"><i class="fa-solid fa-note-sticky" aria-hidden="true"></i> Nota</button>
          <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-agregar-bloque="lista"><i class="fa-solid fa-list-check" aria-hidden="true"></i> Lista</button>
          <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-agregar-bloque="imagen"><i class="fa-regular fa-image" aria-hidden="true"></i> Imagen</button>
        </div>
      </div>
      <script type="application/json" id="ev-bloques-datos"><?= json_pagina($bloques) ?></script>
      <input type="hidden" name="bloques" value="" data-ev-bloques-campo>
      <noscript><p class="ev-texto-alerta mt-3">El editor de bloques necesita JavaScript.</p></noscript>
      <div class="ev-card-pie">
        <span class="ev-persona-sub me-auto" data-ev-bloques-estado aria-live="polite"></span>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar lección</button>
      </div>
    </section>
  </form>
<?php else: ?>
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-contenido">
    <h2 class="chart-titulo mb-1" id="titulo-contenido">Contenido</h2>
    <?php if ($l['resumen']): ?><p class="page-subtitulo mb-3"><?= e($l['resumen']) ?></p><?php endif; ?>
    <?= $l['bloques'] === [] ? '<p class="ev-texto-gris mb-0">Sin contenido.</p>' : parcial('leccion_bloques', ['bloques' => $l['bloques']]) ?>
    <script type="application/json" id="ev-bloques-datos"><?= json_pagina($l['bloques']) ?></script>
  </section>
<?php endif; ?>

  <!-- Pregunta rápida -->
  <section class="ev-card" id="repaso" data-aos="fade-up" aria-labelledby="titulo-repaso">
    <div class="ev-card-encabezado">
      <div class="d-flex gap-3 align-items-start">
        <span class="ev-statcard-icono ev-tono-purple"><i class="fa-solid fa-circle-question" aria-hidden="true"></i></span>
        <div><h2 class="chart-titulo" id="titulo-repaso">Pregunta rápida <span class="ev-persona-sub fw-normal">(opcional)</span></h2>
          <p class="page-subtitulo">Aparece al final de la lección para repasar. No tiene calificación: el alumno ve al momento si acertó.</p></div>
      </div>
      <?php if ($editable && $l['repaso'] === null): ?>
        <button type="button" class="btn btn-ev-secondary btn-sm text-nowrap" data-ev-pregunta-nueva data-ev-accion="<?= e(url($base . '/repaso')) ?>">
          <i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar pregunta</button>
      <?php endif; ?>
    </div>
    <?php if ($l['repaso'] === null): ?>
      <p class="mb-0 ev-texto-gris">Esta lección no tiene pregunta rápida.</p>
    <?php else: ?>
      <div class="ev-pregunta">
        <?= parcial('pregunta_tarjeta', ['p' => $l['repaso'], 'editable' => $editable, 'accionEditar' => url($base . '/repaso'),
            'accionEliminar' => url($base . '/repaso/eliminar'), 'textoEliminar' => '¿Quitar la pregunta rápida?']) ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php if (!$editable): ?></div><?php endif; ?>

<?= parcial('lectura_inmersiva', ['imagenes' => url('/cursos/imagenes/')]) ?>
<?php if ($editable): ?>
<?= parcial('modal_confirmar', ['id' => 'modal-eliminar', 'variante' => 'danger', 'icono' => 'fa-trash', 'iconoBoton' => 'fa-trash', 'boton' => 'Sí, eliminar']) ?>
<?= parcial('modal_confirmar', ['id' => 'modal-eliminar-pregunta', 'variante' => 'danger', 'icono' => 'fa-trash', 'iconoBoton' => 'fa-trash', 'boton' => 'Sí, quitar']) ?>
<?= parcial('pregunta_modal', [
    'accion'  => url($base . '/repaso'), 'destino' => 'Pregunta rápida de la lección ' . (int) $l['numero'],
    'enModal' => $enModal, 'editando' => $enModal && $l['repaso'] !== null, 'viejo' => $viejo, 'errores' => $errores,
]) ?>
<?php endif; ?>
