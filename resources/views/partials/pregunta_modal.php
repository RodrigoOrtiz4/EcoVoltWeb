<?php
/**
 * Modal para agregar o editar una pregunta (de la evaluación del curso o la pregunta rápida
 * de una lección). js/cursos.js lo llena con los datos de la pregunta al editarla.
 *
 * @var string $accion   acción del formulario cuando vuelve con errores (si no, la pone el botón)
 * @var string $destino  texto bajo el título (p. ej. "Evaluación del curso")
 * @var bool   $enModal  volvió con errores de esta pregunta
 * @var bool   $editando la pregunta ya existía
 * @var array  $viejo  @var array $errores
 */
$pv = $enModal ? $viejo : [];
$tipoPregunta = $pv['tipo'] ?? 'opcion_multiple';
$error = static fn (string $c): ?string => $enModal ? ($errores[$c] ?? null) : null;
?>
<div class="modal fade" id="modal-pregunta" tabindex="-1" aria-labelledby="modal-pregunta-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content" method="post" action="<?= e($accion) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="modal-header">
        <div><h2 class="modal-title" id="modal-pregunta-titulo"><?= $editando ? 'Editar pregunta' : 'Nueva pregunta' ?></h2>
          <p class="form-subtitle mb-0"><?= e($destino) ?></p></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <div class="ev-field">
          <label class="ev-field-label" for="pregunta-enunciado">Pregunta</label>
          <textarea id="pregunta-enunciado" name="enunciado" class="form-control<?= $error('enunciado') ? ' is-invalid' : '' ?>" rows="2" maxlength="500"
                    required data-ev-requerido="Escribe la pregunta." placeholder="Ej. ¿Qué es el consumo fantasma?" aria-describedby="nota-pregunta-enunciado"><?= e($pv['enunciado'] ?? '') ?></textarea>
          <div class="ev-field-note<?= $error('enunciado') ? ' is-error' : '' ?>" id="nota-pregunta-enunciado"><?= e((string) $error('enunciado')) ?></div>
        </div>

        <div class="ev-field">
          <span class="ev-field-label">Tipo de pregunta</span>
          <div class="ev-segmentado" role="radiogroup" aria-label="Tipo de pregunta">
            <input type="radio" class="btn-check" name="tipo" id="tipo-om" value="opcion_multiple"<?= $tipoPregunta !== 'verdadero_falso' ? ' checked' : '' ?>>
            <label for="tipo-om">Opción múltiple</label>
            <input type="radio" class="btn-check" name="tipo" id="tipo-vf" value="verdadero_falso"<?= $tipoPregunta === 'verdadero_falso' ? ' checked' : '' ?>>
            <label for="tipo-vf">Verdadero / falso</label>
          </div>
        </div>

        <fieldset class="ev-field" data-ev-bloque="opcion_multiple"<?= $tipoPregunta === 'verdadero_falso' ? ' hidden' : '' ?>>
          <legend class="ev-field-label">Opciones <span class="text-lowercase fw-normal">(de 2 a 4; marca la correcta)</span></legend>
          <?php for ($k = 0; $k < 4; $k++): ?>
            <div class="ev-opcion-editor">
              <input type="radio" class="form-check-input" name="correcta" value="<?= $k ?>" id="correcta-<?= $k ?>" aria-label="Opción <?= $k + 1 ?> es la correcta"
                     <?= (string) ($pv['correcta'] ?? '') === (string) $k ? 'checked' : '' ?>>
              <input type="text" class="form-control" name="opciones[]" maxlength="255" value="<?= e($pv['opciones'][$k] ?? '') ?>"
                     placeholder="Opción <?= $k + 1 ?><?= $k >= 2 ? ' (opcional)' : '' ?>" aria-label="Texto de la opción <?= $k + 1 ?>">
            </div>
          <?php endfor; ?>
          <?php foreach (['opciones', 'correcta'] as $campoError): if ($error($campoError) && $tipoPregunta !== 'verdadero_falso'): ?>
            <div class="ev-field-note is-error"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($error($campoError)) ?></div>
          <?php endif; endforeach; ?>
        </fieldset>

        <fieldset class="ev-field" data-ev-bloque="verdadero_falso"<?= $tipoPregunta === 'verdadero_falso' ? '' : ' hidden' ?>>
          <legend class="ev-field-label">Respuesta correcta</legend>
          <div class="ev-segmentado" role="radiogroup" aria-label="Respuesta correcta">
            <input type="radio" class="btn-check" name="correctaVf" id="vf-verdadero" value="verdadero"<?= ($pv['correctaVf'] ?? '') === 'verdadero' ? ' checked' : '' ?>>
            <label for="vf-verdadero">Verdadero</label>
            <input type="radio" class="btn-check" name="correctaVf" id="vf-falso" value="falso"<?= ($pv['correctaVf'] ?? '') === 'falso' ? ' checked' : '' ?>>
            <label for="vf-falso">Falso</label>
          </div>
          <?php if ($error('correcta') && $tipoPregunta === 'verdadero_falso'): ?>
            <div class="ev-field-note is-error"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($error('correcta')) ?></div>
          <?php endif; ?>
        </fieldset>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar pregunta</button>
      </div>
    </form>
  </div>
</div>
