<?php
/**
 * ConfirmDialog: modal con formulario POST. Los botones que lo abren definen
 * data-ev-accion (URL), data-ev-titulo, data-ev-mensaje, data-ev-boton y data-ev-valor.
 *
 * @var string $id  @var string $variante danger|primary  @var string $icono
 * @var string|null $campoValor nombre de un campo oculto que recibe data-ev-valor
 */
$variante = $variante ?? 'danger';
?>
<div class="modal fade" id="<?= e($id) ?>" tabindex="-1" aria-labelledby="<?= e($id) ?>-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="" data-ev-formulario>
      <?= campo_csrf() ?>
      <?php if (!empty($campoValor)): ?><input type="hidden" name="<?= e($campoValor) ?>" data-ev-modal-valor><?php endif; ?>
      <div class="modal-body pb-2">
        <div class="ev-modal-icono ev-tono-<?= $variante === 'danger' ? 'danger' : 'success' ?>"><i class="fa-solid <?= e($icono ?? 'fa-circle-question') ?>" aria-hidden="true"></i></div>
        <h2 class="modal-title" id="<?= e($id) ?>-titulo" data-ev-modal-titulo><?= e($titulo ?? '') ?></h2>
        <p class="form-subtitle mb-0" data-ev-modal-mensaje><?= e($mensaje ?? '') ?></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn <?= $variante === 'danger' ? 'btn-ev-danger' : 'btn-ev-primary' ?>" data-ev-modal-boton>
          <i class="fa-solid <?= e($iconoBoton ?? 'fa-check') ?>" aria-hidden="true"></i> <?= e($boton ?? 'Sí, continuar') ?>
        </button>
      </div>
    </form>
  </div>
</div>
