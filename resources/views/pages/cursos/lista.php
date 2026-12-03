<?php
/**
 * Cursos del Docente (RF-033).
 *
 * @var list<array> $cursos  @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Cursos',
    'subtitulo' => 'Crea cursos con una evaluación y lecciones, y publícalos en tus grupos para que los vean en la app.',
    'acciones'  => '<button type="button" class="btn btn-ev-primary" data-bs-toggle="modal" data-bs-target="#modal-curso"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nuevo curso</button>',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?>

<?php if ($cursos === []): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-book-open', 'titulo' => 'Aún no tienes cursos', 'mensaje' => 'Crea tu primer curso con el botón "Nuevo curso".']) ?></div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($cursos as $i => $c): $publicado = $c['estado'] === 'publicado'; ?>
    <div class="col-md-6 col-xl-4">
      <a class="ev-card ev-curso h-100" href="<?= e(url('/cursos/' . $c['id'])) ?>" data-aos="fade-up" data-aos-delay="<?= min(300, $i * 50) ?>">
        <span class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <?= parcial('insignia', $publicado ? ['texto' => 'Publicado', 'tono' => 'success', 'icono' => 'fa-circle-check'] : ['texto' => 'Borrador', 'tono' => 'gray', 'icono' => 'fa-pen']) ?>
          <span class="ev-persona-sub"><i class="fa-solid fa-list-ol" aria-hidden="true"></i> <?= (int) $c['totalLecciones'] ?> <?= (int) $c['totalLecciones'] === 1 ? 'lección' : 'lecciones' ?></span>
        </span>
        <span class="ev-curso-titulo"><?= e($c['titulo']) ?></span>
        <?php if ($c['descripcion']): ?><span class="ev-curso-descripcion"><?= e($c['descripcion']) ?></span><?php endif; ?>
        <span class="ev-curso-grupos"><i class="fa-solid fa-people-group" aria-hidden="true"></i>
          <?= $publicado && $c['gruposNombres'] ? e($c['gruposNombres']) : 'Sin publicar' ?></span>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Nuevo curso -->
<div class="modal fade" id="modal-curso" tabindex="-1" aria-labelledby="modal-curso-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e(url('/cursos')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="modal-header">
        <h2 class="modal-title" id="modal-curso-titulo">Nuevo curso</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <?= parcial('campo', ['nombre' => 'titulo', 'id' => 'curso-titulo', 'etiqueta' => 'Título', 'icono' => 'fa-book-open', 'valor' => $viejo['titulo'] ?? '',
            'error' => $errores['titulo'] ?? null, 'maxlength' => 100, 'requerido' => true, 'mensajeRequerido' => 'Escribe el título del curso.',
            'placeholder' => 'Ej. Cuidemos la energía en casa']) ?>
        <div class="ev-field">
          <label class="ev-field-label" for="curso-descripcion">Descripción <span class="text-lowercase fw-normal">(opcional)</span></label>
          <textarea id="curso-descripcion" name="descripcion" class="form-control<?= isset($errores['descripcion']) ? ' is-invalid' : '' ?>" rows="3" maxlength="1000"
                    placeholder="De qué trata y para qué grados es."><?= e($viejo['descripcion'] ?? '') ?></textarea>
          <div class="ev-field-note<?= isset($errores['descripcion']) ? ' is-error' : '' ?>"><?= isset($errores['descripcion']) ? e($errores['descripcion']) : '' ?></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Creando…"><i class="fa-solid fa-plus" aria-hidden="true"></i> Crear curso</button>
      </div>
    </form>
  </div>
</div>
