<?php
/**
 * Avance y posiciones: resumen por grupo (RF-036, RF-037).
 * El Docente ve sus grupos; el Administrativo, todos.
 *
 * @var ?array $avance  @var ?array $alerta  @var array $flash
 */
use App\Services\Sesion;

$esAdmin = Sesion::rol() === 'ADMINISTRATIVO';
$grupos = $avance['grupos'] ?? [];
$escuela = $avance['escuela'] ?? null;
$apoyo = array_values(array_filter($grupos, static fn (array $g): bool => $g['necesitaApoyo']));
$porcentaje = static fn (?float $v): string => $v === null ? '—' : numero($v, $v == (int) $v ? 0 : 1) . ' %';
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Avance y posiciones',
    'subtitulo' => $esAdmin ? 'Avance de aprendizaje de todos los grupos de la escuela.' : 'Avance de aprendizaje de tus grupos.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($avance !== null): ?>
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-children', 'tono' => 'success', 'valor' => (string) $escuela['alumnos'], 'etiqueta' => 'Alumnos en los grupos']) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-list-check', 'tono' => 'purple', 'valor' => $porcentaje($escuela['avance']), 'etiqueta' => 'Avance promedio de los cursos', 'retraso' => 60]) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-circle-play', 'tono' => 'info', 'valor' => numero($escuela['promedioInicial'], 1), 'unidad' => '/ 100', 'etiqueta' => 'Calificación inicial promedio', 'retraso' => 120]) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-flag-checkered', 'tono' => 'success', 'valor' => numero($escuela['promedioFinal'], 1), 'unidad' => '/ 100', 'etiqueta' => 'Calificación final promedio', 'retraso' => 180]) ?></div>
</div>

<?php if ($apoyo !== []): ?>
<div class="ev-alert ev-alert-amber" role="status" data-aos="fade-up">
  <i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>
  <div><p class="fw-semibold"><?= count($apoyo) === 1 ? 'Un grupo necesita apoyo' : count($apoyo) . ' grupos necesitan apoyo' ?>: <?= e(implode(', ', array_column($apoyo, 'nombre'))) ?></p>
    <p>Son los de menor desempeño (avance y calificación final) y quedan por debajo del promedio.</p></div>
</div>
<?php endif; ?>

<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
  <?php if ($grupos === []): ?>
    <?= parcial('estado_vacio', ['icono' => 'fa-people-group', 'titulo' => 'No hay grupos activos', 'mensaje' => 'El avance aparece cuando los alumnos empiezan los cursos publicados.']) ?>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover ev-table ev-tabla-avance">
      <thead><tr>
        <th scope="col">Grupo</th><?php if ($esAdmin): ?><th scope="col">Docente</th><?php endif; ?>
        <th scope="col" class="text-center">Alumnos</th><th scope="col" class="ev-col-barra">Avance</th>
        <th scope="col" class="text-center">Inicial</th><th scope="col" class="text-center">Final</th>
        <th scope="col" class="ev-col-acciones"><span class="visually-hidden">Detalle</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($grupos as $g): ?>
        <tr<?= $g['necesitaApoyo'] ? ' class="ev-fila-apoyo"' : '' ?>>
          <td><span class="ev-persona-nombre"><?= e($g['nombre']) ?></span>
            <?php if ($g['necesitaApoyo']): ?><span class="d-block mt-1"><?= parcial('insignia', ['texto' => 'Necesita apoyo', 'tono' => 'amber', 'icono' => 'fa-hand-holding-heart']) ?></span><?php endif; ?></td>
          <?php if ($esAdmin): ?><td><?= e($g['docente']) ?></td><?php endif; ?>
          <td class="text-center"><?= (int) $g['alumnos'] ?></td>
          <td class="ev-col-barra">
            <?php if ($g['avance'] === null): ?><span class="ev-persona-sub"><?= $g['alumnos'] === 0 ? 'Sin alumnos' : 'Sin cursos publicados' ?></span>
            <?php else: ?><div class="ev-barra-porcentaje"><span style="width: <?= min(100, (float) $g['avance']) ?>%"></span></div><span class="ev-persona-sub"><?= $porcentaje($g['avance']) ?></span><?php endif; ?>
          </td>
          <td class="text-center"><?= numero($g['promedioInicial'], 1) ?></td>
          <td class="text-center fw-semibold"><?= numero($g['promedioFinal'], 1) ?></td>
          <td class="ev-col-acciones"><a class="btn btn-ev-texto btn-sm" href="<?= e(url('/avance/grupos/' . $g['id'])) ?>">Ver detalle <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
