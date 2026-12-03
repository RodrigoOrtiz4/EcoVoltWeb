<?php
/**
 * Evaluación de un curso (migración 010): un solo banco de preguntas que el alumno contesta
 * al empezar (inicial) y otra vez al terminar las lecciones (final), para medir cuánto aprendió.
 *
 * @var array $evaluacion  @var int $preguntaEditada
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash  @var ?string $modal
 */
$ev = $evaluacion;
$editable = $ev['editable'];
$base = '/cursos/' . $ev['curso']['id'] . '/evaluacion';
$enModal = !empty($modal) && $modal === 'modal-pregunta';
$total = count($ev['preguntas']);
$faltan = max(0, (int) $ev['minimas'] - $total);
?>
<a class="ev-volver" href="<?= e(url('/cursos/' . $ev['curso']['id'])) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a <?= e($ev['curso']['titulo']) ?></a>

<?= parcial('encabezado_pagina', [
    'titulo'    => 'Evaluación del curso',
    'subtitulo' => $editable ? 'Escribe preguntas sobre lo que enseñan las lecciones. Mínimo ' . (int) $ev['minimas'] . '; con 5 a 10 se mide mejor el aprendizaje.'
        : 'El curso está publicado: sus preguntas ya no se editan.',
    'acciones'  => $editable ? '<button type="button" class="btn btn-ev-primary" data-ev-pregunta-nueva data-ev-accion="' . e(url($base . '/preguntas')) . '"><i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar pregunta</button>' : '',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $enModal ? null : $alerta, 'flash' => $flash]) ?>

<div class="row g-3 mb-4" data-aos="fade-up">
  <div class="col-md-6">
    <div class="ev-card ev-evaluacion-momento h-100">
      <span class="ev-paso-icono ev-tono-info"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
      <div><h2 class="chart-titulo mb-1">Evaluación inicial</h2>
        <p class="mb-0 ev-persona-sub">La contestan antes de la primera lección. Sirve como punto de partida: no ven las respuestas correctas, para no adelantarles el contenido.</p></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="ev-card ev-evaluacion-momento h-100">
      <span class="ev-paso-icono ev-tono-success"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
      <div><h2 class="chart-titulo mb-1">Evaluación final</h2>
        <p class="mb-0 ev-persona-sub">Las mismas preguntas, al terminar todas las lecciones. Ven sus respuestas, cuánto mejoraron y ganan los puntos del curso.</p></div>
    </div>
  </div>
</div>

<section class="ev-card" id="preguntas" data-aos="fade-up" aria-labelledby="titulo-preguntas">
  <div class="ev-card-encabezado">
    <div><h2 class="chart-titulo" id="titulo-preguntas">Preguntas <span class="ev-persona-sub fw-normal">(<?= $total ?>)</span></h2>
      <p class="page-subtitulo mb-0">Se muestran a los alumnos en este orden, una por pantalla.</p></div>
  </div>
  <?php if ($faltan > 0): ?>
    <p class="ev-texto-alerta mb-3"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
      <?= $faltan === 1 ? 'Falta 1 pregunta' : 'Faltan ' . $faltan . ' preguntas' ?> para poder publicar el curso.</p>
  <?php endif; ?>
  <?php if ($ev['preguntas'] === []): ?>
    <?= parcial('estado_vacio', ['icono' => 'fa-clipboard-question', 'titulo' => 'Aún no hay preguntas', 'mensaje' => $editable ? 'Agrega la primera con el botón "Agregar pregunta".' : 'Este curso no tiene preguntas.']) ?>
  <?php else: ?>
  <ol class="ev-preguntas">
    <?php foreach ($ev['preguntas'] as $p): ?>
      <li class="ev-pregunta">
        <?= parcial('pregunta_tarjeta', ['p' => $p, 'editable' => $editable, 'accionEditar' => url($base . '/preguntas/' . $p['id']),
            'accionEliminar' => url($base . '/preguntas/' . $p['id'] . '/eliminar'), 'textoEliminar' => '¿Quitar esta pregunta?']) ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</section>

<?php if ($editable): ?>
<?= parcial('modal_confirmar', ['id' => 'modal-eliminar-pregunta', 'variante' => 'danger', 'icono' => 'fa-trash', 'iconoBoton' => 'fa-trash', 'boton' => 'Sí, quitar']) ?>
<?= parcial('pregunta_modal', [
    'accion'   => url($base . '/preguntas' . ($enModal && $preguntaEditada > 0 ? '/' . $preguntaEditada : '')),
    'destino'  => 'Evaluación del curso (inicial y final)',
    'enModal'  => $enModal, 'editando' => $enModal && $preguntaEditada > 0, 'viejo' => $viejo, 'errores' => $errores,
]) ?>
<?php endif; ?>
