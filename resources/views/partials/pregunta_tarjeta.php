<?php
/**
 * Una pregunta con sus opciones (la correcta marcada) y, si se puede editar, los botones
 * para editarla (abre #modal-pregunta) y eliminarla (#modal-eliminar-pregunta).
 *
 * @var array  $p            pregunta de la API (con 'correcta' en cada opción)
 * @var bool   $editable
 * @var string $accionEditar  @var string $accionEliminar
 * @var string $textoEliminar texto del botón y del modal (p. ej. "¿Eliminar esta pregunta?")
 */
$correcta = 0;
foreach ($p['opciones'] as $k => $o) {
    if ($o['correcta']) {
        $correcta = $k;
    }
}
$datosPregunta = ['id' => $p['id'], 'enunciado' => $p['enunciado'], 'tipo' => $p['tipo'],
    'opciones' => array_column($p['opciones'], 'texto'), 'correcta' => $correcta,
    'correctaVf' => $p['tipo'] === 'verdadero_falso' ? ($correcta === 0 ? 'verdadero' : 'falso') : ''];
?>
<div class="d-flex justify-content-between gap-2">
  <p class="ev-pregunta-enunciado"><?= e($p['enunciado']) ?>
    <span class="ev-persona-sub d-block"><?= $p['tipo'] === 'verdadero_falso' ? 'Verdadero / falso' : 'Opción múltiple' ?></span></p>
  <?php if ($editable): ?>
  <div class="d-flex gap-1 flex-shrink-0">
    <button type="button" class="btn btn-ev-secondary btn-sm btn-icono" data-ev-pregunta-editar="<?= e(json_pagina($datosPregunta)) ?>"
            data-ev-accion="<?= e($accionEditar) ?>" aria-label="Editar pregunta" title="Editar"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
    <button type="button" class="btn btn-ev-secondary btn-sm btn-icono" data-ev-confirmar-accion="modal-eliminar-pregunta"
            data-ev-accion="<?= e($accionEliminar) ?>" data-ev-titulo="<?= e($textoEliminar) ?>"
            data-ev-mensaje="«<?= e(mb_strimwidth($p['enunciado'], 0, 90, '…')) ?>»" data-ev-boton="Sí, quitar" aria-label="Quitar pregunta" title="Quitar">
      <i class="fa-solid fa-trash" aria-hidden="true"></i></button>
  </div>
  <?php endif; ?>
</div>
<ul class="ev-opciones">
  <?php foreach ($p['opciones'] as $o): ?>
    <li class="<?= $o['correcta'] ? 'correcta' : '' ?>"><i class="fa-<?= $o['correcta'] ? 'solid fa-circle-check' : 'regular fa-circle' ?>" aria-hidden="true"></i>
      <?= e($o['texto']) ?><?= $o['correcta'] ? ' <span class="visually-hidden">(correcta)</span>' : '' ?></li>
  <?php endforeach; ?>
</ul>
