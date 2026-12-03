<?php
/**
 * Estadísticas de los reportes de desperdicio y fallas (Administrativo y Operativo).
 * Los datos vienen de GET /reportes/estadisticas; las gráficas las dibuja js/reportes.js.
 *
 * @var array $periodos  @var ?string $periodoActivo  @var array $fechas  @var string $hoy
 * @var ?array $estadisticas  @var array $errores  @var ?array $alerta  @var array $flash
 */
$s = $estadisticas;
$t = $s['totales'] ?? null;

// 30 min, 5.5 h, 2.3 días
$duracion = static function (?float $horas): string {
    if ($horas === null) {
        return '—';
    }
    if ($horas < 1) {
        return numero($horas * 60) . ' min';
    }
    // Un decimal solo si hace falta: "2 días", "2.5 días".
    $corto = static fn (float $v): string => numero($v, round($v, 1) == round($v) ? 0 : 1);
    return $horas < 48 ? $corto($horas) . ' h' : $corto($horas / 24) . ' días';
};
$porcentaje = static fn (int $parte, int $total): float => $total > 0 ? $parte * 100 / $total : 0.0;
$textoPeriodo = $s === null ? '' : ($s['periodo'] === null
    ? 'Todos los reportes enviados.'
    : 'Reportes capturados del ' . fecha_dia($s['periodo']['desde']) . ' al ' . fecha_dia($s['periodo']['hasta']) . '.');
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Reportes',
    'subtitulo' => 'Cuántos desperdicios y fallas se reportan, dónde, cuándo y qué tan rápido se atienden.',
]) ?>

<?= parcial('reportes_secciones', ['activa' => 'estadisticas']) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="ev-card mb-3" data-aos="fade-up">
  <form class="ev-periodo" method="get" action="<?= e(url('/reportes/estadisticas')) ?>" novalidate>
    <div>
      <span class="ev-field-label">Periodo</span>
      <div class="ev-chips" role="group" aria-label="Periodos frecuentes">
        <?php foreach ($periodos as $clave => $p): ?>
          <a class="ev-chip ev-chip-boton<?= $clave === $periodoActivo ? ' activo' : '' ?>" href="<?= e(url('/reportes/estadisticas?periodo=' . $clave)) ?>"
             <?= $clave === $periodoActivo ? 'aria-current="true"' : '' ?>><?= e($p['texto']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="ev-periodo-fechas">
      <?php foreach (['desde' => 'Desde', 'hasta' => 'Hasta'] as $campo => $etiqueta): $error = $errores[$campo] ?? null; ?>
        <div class="ev-field">
          <label class="ev-field-label" for="estadisticas-<?= $campo ?>"><?= $etiqueta ?></label>
          <input type="date" class="form-control<?= $error ? ' is-invalid' : '' ?>" id="estadisticas-<?= $campo ?>" name="<?= $campo ?>"
                 value="<?= e((string) ($fechas[$campo] ?? '')) ?>" max="<?= e($hoy) ?>" aria-describedby="nota-estadisticas-<?= $campo ?>"<?= $error ? ' aria-invalid="true"' : '' ?>>
          <div class="ev-field-note<?= $error ? ' is-error' : '' ?>" id="nota-estadisticas-<?= $campo ?>"><?php if ($error): ?><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($error) ?><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Ver</button>
    </div>
  </form>
  <?php if ($s !== null): ?><p class="ev-texto-gris small mb-0 mt-2"><?= e($textoPeriodo) ?></p><?php endif; ?>
</div>

<?php if ($s !== null && $t['reportes'] === 0): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-chart-column', 'titulo' => 'No hay reportes en este periodo',
      'mensaje' => 'Elige otro periodo o "Todos" para ver las estadísticas.']) ?></div>
<?php elseif ($s !== null): ?>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-clipboard-list', 'tono' => 'success', 'valor' => numero($t['reportes']),
      'etiqueta' => $t['reportes'] === 1 ? 'Reporte en el periodo' : 'Reportes en el periodo']) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-hourglass-half', 'tono' => 'amber', 'valor' => numero($t['pendientes']),
      'etiqueta' => 'Por atender (recibidos y en atención)', 'retraso' => 60]) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-circle-check', 'tono' => 'info',
      'valor' => $t['tasaResolucion'] === null ? '—' : numero($t['tasaResolucion'], 1) . ' %', 'etiqueta' => 'Resueltos, sin contar los descartados', 'retraso' => 120]) ?></div>
  <div class="col-sm-6 col-xl-3"><?= parcial('statcard', ['icono' => 'fa-stopwatch', 'tono' => 'purple',
      'valor' => $duracion($s['tiempos']['primeraRespuesta']['medianaHoras']), 'etiqueta' => 'Tiempo típico para la primera respuesta', 'retraso' => 180]) ?></div>
</div>

<script type="application/json" data-ev-datos="estadisticas-reportes"><?= json_pagina([
    'tendencia' => $s['tendencia'], 'areas' => array_slice($s['porArea'], 0, 8),
]) ?></script>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Reportes por <?= $s['tendencia']['unidad'] === 'semana' ? 'semana' : 'mes' ?></h2>
      <p class="page-subtitulo mb-3"><?= $s['tendencia']['unidad'] === 'semana' ? 'Cada barra es una semana, de lunes a domingo.' : 'Cada barra es un mes.' ?> Desperdicios y fallas por separado.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="tendencia" role="img" aria-label="Gráfica de reportes de desperdicio y de falla por <?= e($s['tendencia']['unidad']) ?>"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="ev-card h-100" data-aos="fade-up" data-aos-delay="80">
      <h2 class="chart-titulo">Estatus y tipo</h2>
      <p class="page-subtitulo mb-3">Cómo van los reportes del periodo.</p>
      <ul class="ev-distribucion">
        <?php foreach ($t['porEstatus'] as $estatus => $n): ?>
          <li>
            <span class="ev-distribucion-texto"><i class="fa-solid <?= e(texto('icono_estatus_reporte', $estatus)) ?> ev-tono-texto-<?= e(texto('insignia_estatus_reporte', $estatus)) ?>" aria-hidden="true"></i>
              <?= e(texto('estatus_reporte', $estatus)) ?></span>
            <span class="ev-distribucion-valor"><?= numero($n) ?> <span class="ev-texto-gris">(<?= numero($porcentaje($n, $t['reportes'])) ?> %)</span></span>
            <span class="ev-distribucion-barra ev-tono-barra-<?= e(texto('insignia_estatus_reporte', $estatus)) ?>"><span style="width: <?= round($porcentaje($n, $t['reportes']), 1) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <hr>
      <ul class="ev-distribucion">
        <?php foreach ($t['porTipo'] as $tipo => $n): ?>
          <li>
            <span class="ev-distribucion-texto"><i class="<?= e(texto('icono_tipo_reporte', $tipo)) ?> ev-tono-texto-<?= $tipo === 'falla' ? 'danger' : 'amber' ?>" aria-hidden="true"></i>
              <?= e(texto('tipo_reporte', $tipo)) ?></span>
            <span class="ev-distribucion-valor"><?= numero($n) ?> <span class="ev-texto-gris">(<?= numero($porcentaje($n, $t['reportes'])) ?> %)</span></span>
            <span class="ev-distribucion-barra ev-tono-barra-<?= $tipo === 'falla' ? 'danger' : 'amber' ?>"><span style="width: <?= round($porcentaje($n, $t['reportes']), 1) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Áreas con más reportes</h2>
      <p class="page-subtitulo mb-3"><?= count($s['porArea']) > 8 ? 'Las 8 áreas con más reportes.' : 'Todas las áreas con reportes.' ?> Pasa el cursor para ver cuántos siguen pendientes.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="areas-reportes" role="img" aria-label="Gráfica de reportes por área"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="ev-card ev-card-sin-relleno h-100" data-aos="fade-up" data-aos-delay="80">
      <div class="px-3 pt-3 mb-2"><h2 class="chart-titulo">Quién los atiende</h2>
        <p class="page-subtitulo">Reportes que cada persona tomó (quedaron a su cargo) y que marcó como resueltos.</p></div>
      <?php if ($s['atencion'] === []): ?>
        <?= parcial('estado_vacio', ['icono' => 'fa-user-clock', 'titulo' => 'Nadie ha tomado reportes', 'mensaje' => 'Aparecerán cuando alguien cambie un reporte a "En atención".']) ?>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table ev-table mb-0">
          <thead><tr><th scope="col">Persona</th><th scope="col" class="text-end">Tomados</th><th scope="col" class="text-end">Resueltos</th></tr></thead>
          <tbody>
            <?php foreach ($s['atencion'] as $p): ?>
              <tr><td class="fw-semibold"><?= e($p['nombre']) ?></td><td class="text-end"><?= numero($p['tomados']) ?></td><td class="text-end"><?= numero($p['resueltos']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
  <div class="px-3 pt-3 mb-2"><h2 class="chart-titulo">Pendientes que llevan más tiempo</h2>
    <p class="page-subtitulo">Recibidos o en atención con 3 días o más de espera, del que más espera al más reciente.</p></div>
  <?php if ($s['pendientesAntiguos'] === []): ?>
    <?= parcial('estado_vacio', ['icono' => 'fa-circle-check', 'titulo' => 'No hay pendientes atrasados', 'mensaje' => 'Ningún reporte del periodo lleva 3 días o más sin resolverse.']) ?>
  <?php else: ?>
  <ul class="ev-lista-reportes">
    <?php foreach ($s['pendientesAntiguos'] as $r): ?>
      <li>
        <a class="ev-reporte-item" href="<?= e(url('/reportes/' . $r['id'])) ?>">
          <span class="ev-min-0 flex-grow-1">
            <span class="ev-reporte-descripcion"><?= e($r['descripcion']) ?></span>
            <span class="ev-reporte-meta">
              <span><i class="<?= e(texto('icono_tipo_reporte', $r['tipo'])) ?>" aria-hidden="true"></i> <?= e(texto('tipo_reporte', $r['tipo'])) ?></span>
              <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($r['area']) ?></span>
              <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= (int) $r['diasEsperando'] ?> días esperando</span>
            </span>
          </span>
          <span class="ev-reporte-estatus">
            <?= parcial('insignia', ['texto' => texto('estatus_reporte', $r['estatus']), 'tono' => texto('insignia_estatus_reporte', $r['estatus']),
                'icono' => texto('icono_estatus_reporte', $r['estatus'])]) ?>
            <i class="fa-solid fa-chevron-right ev-texto-gris" aria-hidden="true"></i>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
<?php endif; ?>
