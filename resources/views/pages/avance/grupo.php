<?php
/**
 * Avance de un grupo: tabla de posiciones (RF-029), avance por alumno (RF-036)
 * y resultados de la evaluación inicial y final de cada curso (RF-037; migración 010).
 *
 * @var array $datos  @var ?array $alerta  @var array $flash
 */
$g = $datos['grupo'];
$alumnos = $datos['alumnos'];
$cursos = $datos['cursos'];
$publicadas = (int) $datos['sesionesPublicadas'];
$cursosPublicados = (int) ($datos['cursosPublicados'] ?? 0);
$porNombre = $alumnos;
usort($porNombre, static fn (array $a, array $b): int => strcmp($a['nombre'], $b['nombre']));
?>
<a class="ev-volver" href="<?= e(url('/avance')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al avance</a>

<?= parcial('encabezado_pagina', [
    'titulo'    => 'Avance de ' . $g['nombre'],
    'subtitulo' => count($alumnos) . (count($alumnos) === 1 ? ' alumno' : ' alumnos') . ' · ' . $cursosPublicados . ($cursosPublicados === 1 ? ' curso' : ' cursos')
        . ' con ' . $publicadas . ($publicadas === 1 ? ' lección publicada' : ' lecciones publicadas'),
]) ?>

<?= parcial('alerta_formulario', ['alerta' => null, 'flash' => $flash ?? []]) ?>

<?php if ($alumnos === []): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-user-plus', 'titulo' => 'Este grupo aún no tiene alumnos',
      'mensaje' => 'Los alumnos entran desde la app con el código ' . $g['codigo'] . '.']) ?></div>
<?php else: ?>
<div class="row g-3">
  <!-- Tabla de posiciones -->
  <div class="col-lg-5">
    <section class="ev-card h-100" data-aos="fade-up" aria-labelledby="titulo-posiciones">
      <h2 class="chart-titulo" id="titulo-posiciones">Tabla de posiciones</h2>
      <p class="page-subtitulo mb-3">Los 6 primeros lugares en puntos de impacto por cursos terminados y retos validados.</p>
      <ol class="ev-posiciones">
        <?php foreach (array_slice($alumnos, 0, 6) as $a): ?>
          <li>
            <span class="ev-rank<?= $a['lugar'] <= 3 ? ' ev-rank-' . (int) $a['lugar'] : '' ?>" aria-label="Lugar <?= (int) $a['lugar'] ?>"><?= (int) $a['lugar'] ?></span>
            <span class="ev-min-0 flex-grow-1 ev-persona-nombre text-truncate"><?= e($a['nombre']) ?></span>
            <span class="ev-posiciones-puntos"><?= (int) $a['puntos'] ?> <small>pts</small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <!-- Resultados por curso -->
  <div class="col-lg-7">
    <section class="ev-card h-100" data-aos="fade-up" data-aos-delay="80" aria-labelledby="titulo-sesiones">
      <h2 class="chart-titulo" id="titulo-sesiones">Resultados por curso</h2>
      <p class="page-subtitulo mb-3">Promedio del grupo en la evaluación inicial y en la final (0 a 100). Son las mismas preguntas: la diferencia es lo que aprendieron.</p>
      <?php if ($cursos === []): ?>
        <p class="ev-texto-gris mb-0">Todavía no hay cursos publicados en este grupo.</p>
      <?php else: ?>
        <script type="application/json" data-ev-datos="sesiones"><?= json_pagina(array_map(static fn (array $c): array => [
            'nombre' => $c['titulo'], 'inicial' => $c['promedioInicial'], 'final' => $c['promedioFinal'], 'completaron' => $c['terminaron']], $cursos)) ?></script>
        <div class="ev-grafica"><canvas data-ev-grafica="sesiones" role="img" aria-label="Gráfica del promedio inicial y final de cada curso"></canvas></div>
      <?php endif; ?>
    </section>
  </div>
</div>

<!-- Avance por alumno -->
<section class="ev-card ev-card-sin-relleno mt-3" data-aos="fade-up" aria-labelledby="titulo-alumnos">
  <div class="px-3 pt-3 mb-2"><h2 class="chart-titulo" id="titulo-alumnos">Avance por alumno</h2>
    <p class="page-subtitulo">Lecciones terminadas de las publicadas en el grupo, cursos que completó y su calificación promedio en la evaluación inicial y en la final.</p></div>
  <div class="table-responsive">
    <table class="table table-hover ev-table">
      <thead><tr><th scope="col">Alumno</th><th scope="col" class="ev-col-barra">Avance</th><th scope="col" class="text-center">Cursos</th><th scope="col" class="text-center">Inicial</th>
        <th scope="col" class="text-center">Final</th><th scope="col" class="text-center">Retos</th><th scope="col" class="text-center">Puntos</th></tr></thead>
      <tbody>
      <?php foreach ($porNombre as $a): ?>
        <tr>
          <td><span class="ev-persona-nombre d-block"><?= e($a['nombre']) ?></span><span class="ev-persona-sub"><?= e($a['correo']) ?></span></td>
          <td class="ev-col-barra">
            <div class="ev-barra-porcentaje"><span style="width: <?= min(100, (float) ($a['avance'] ?? 0)) ?>%"></span></div>
            <span class="ev-persona-sub"><?= (int) $a['sesiones'] ?> de <?= $publicadas ?> lecciones</span>
          </td>
          <td class="text-center"><?php if ($a['cursosTerminados'] !== []): $lista = 'Terminó: ' . implode(', ', $a['cursosTerminados']); ?>
            <span class="ev-cursos-terminados" title="<?= e($lista) ?>" aria-label="<?= (int) $a['cursos'] ?> de <?= $cursosPublicados ?> cursos. <?= e($lista) ?>" tabindex="0"><?= (int) $a['cursos'] ?> de <?= $cursosPublicados ?></span>
            <?php else: ?><?= $cursosPublicados > 0 ? '0 de ' . $cursosPublicados : '—' ?><?php endif; ?></td>
          <td class="text-center"><?= numero($a['promedioInicial'], 1) ?></td>
          <td class="text-center fw-semibold"><?= numero($a['promedioFinal'], 1) ?></td>
          <td class="text-center"><?= (int) $a['retos'] ?></td>
          <td class="text-center fw-semibold"><?= (int) $a['puntos'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
