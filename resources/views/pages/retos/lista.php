<?php
/**
 * Retos del Docente.
 *
 * @var list<array> $retos  @var int $porValidar
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash  @var ?string $modal
 */
$tipos = ['escuela' => ['En la escuela', 'fa-school'], 'hogar' => ['En casa', 'fa-house']];
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Retos',
    'subtitulo' => 'Crea retos de ahorro para tus grupos. Tus alumnos los envían desde la app y tú los validas para darles sus puntos.',
    'acciones'  => '<button type="button" class="btn btn-ev-primary" data-bs-toggle="modal" data-bs-target="#modal-reto"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nuevo reto</button>',
]) ?>

<?= parcial('retos_secciones', ['activa' => 'retos', 'porValidar' => $porValidar]) ?>

<?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?>

<?php if ($retos === []): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-medal', 'titulo' => 'Aún no tienes retos',
      'mensaje' => 'Crea uno con "Nuevo reto" y publícalo en tus grupos.']) ?></div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($retos as $i => $r): $publicado = $r['estado'] === 'publicado'; [$tipoTexto, $tipoIcono] = $tipos[$r['tipo']] ?? $tipos['escuela']; ?>
    <div class="col-md-6 col-xl-4">
      <a class="ev-card ev-curso h-100" href="<?= e(url('/retos/' . $r['id'])) ?>" data-aos="fade-up" data-aos-delay="<?= min(300, $i * 50) ?>">
        <span class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <?= parcial('insignia', $publicado ? ['texto' => 'Publicado', 'tono' => 'success', 'icono' => 'fa-circle-check'] : ['texto' => 'Borrador', 'tono' => 'gray', 'icono' => 'fa-pen']) ?>
          <span class="ev-persona-sub"><i class="fa-solid <?= $tipoIcono ?>" aria-hidden="true"></i> <?= $tipoTexto ?> · <?= (int) $r['puntos'] ?> pts</span>
        </span>
        <span class="ev-curso-titulo"><?= e($r['titulo']) ?></span>
        <span class="ev-curso-descripcion"><?= e($r['descripcion']) ?></span>
        <span class="ev-curso-grupos"><i class="fa-solid fa-people-group" aria-hidden="true"></i>
          <?= $publicado && $r['gruposNombres'] ? e($r['gruposNombres']) : 'Sin publicar' ?></span>
        <?php if ($publicado): ?>
          <span class="ev-reto-cuentas">
            <?php if ($r['porValidar'] > 0): ?><?= parcial('insignia', ['texto' => $r['porValidar'] . ' por validar', 'tono' => 'amber', 'icono' => 'fa-hourglass-half']) ?><?php endif; ?>
            <?= parcial('insignia', ['texto' => $r['validados'] . ($r['validados'] === 1 ? ' validado' : ' validados'), 'tono' => 'success', 'icono' => 'fa-circle-check']) ?>
            <?php if ($r['fechaLimite']): ?><span class="ev-persona-sub"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Hasta el <?= e(fecha_dia($r['fechaLimite'])) ?></span><?php endif; ?>
          </span>
        <?php endif; ?>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Nuevo reto -->
<div class="modal fade" id="modal-reto" tabindex="-1" aria-labelledby="modal-reto-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e(url('/retos')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="modal-header">
        <h2 class="modal-title" id="modal-reto-titulo">Nuevo reto</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <?= parcial('reto_campos', ['valores' => !empty($modal) ? $viejo : [], 'errores' => !empty($modal) ? $errores : [], 'prefijo' => 'nuevo']) ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Creando…"><i class="fa-solid fa-plus" aria-hidden="true"></i> Crear reto</button>
      </div>
    </form>
  </div>
</div>
