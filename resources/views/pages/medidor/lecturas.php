<?php
/**
 * Lecturas semanales del medidor (solo lectura: las registra el Responsable de lectura en la app móvil).
 * El inicio se toma al empezar las clases de la semana y el cierre al terminarlas; con feriados
 * no siempre caen en lunes y viernes.
 *
 * Arriba, en un solo renglón: el periodo (las últimas 8 semanas, un bloque —mes, bimestre, trimestre,
 * cuatrimestre, semestre o año— o fechas personalizadas) y con qué compararlo (periodo anterior o el
 * mismo del año pasado). Al comparar, las tarjetas muestran la diferencia y las gráficas ponen las
 * semanas de los dos periodos lado a lado. Al final, el historial de lecturas del periodo.
 *
 * @var array $filtros  @var array $resultado  @var ?array $consumos  @var ?array $comparacion  @var ?array $estadoSemanas
 * @var array $periodos  @var string $periodo  @var string $comparar  @var array $opcionesComparar  @var array $consulta
 * @var array $campos  @var ?array $fechas  @var ?array $base  @var ?array $comparado
 * @var array $errores  @var string $hoy  @var ?array $alerta  @var array $flash
 */
$tipos = ['inicio' => 'Inicio de clases', 'cierre' => 'Cierre de clases'];
$hayFiltros = array_filter($filtros) !== [] || $fechas !== null;
$semanaActual = $estadoSemanas['semanaActual'] ?? [];
$semanas = $consumos['semanas'] ?? [];
$resumen = $consumos['resumen'] ?? null;
$r2 = $comparacion['resumen'] ?? null;
$umbral = $consumos['umbralFantasmaKwh'] ?? null;
$ultimaSemana = null;
$ultimoFinde = null;
foreach (array_reverse($semanas) as $s) {
    $ultimaSemana ??= $s['semanaKwh'] !== null ? $s : null;
    $ultimoFinde ??= $s['finSemanaKwh'] !== null ? $s : null;
}
$estadoLectura = [
    'hecha'     => ['Tomada', 'success', 'fa-circle-check'],
    'pendiente' => ['Pendiente', 'gray', 'fa-clock'],
    'vencida'   => ['Falta', 'danger', 'fa-circle-exclamation'],
];
$textoPeriodo = static fn (array $p): string => fecha_dia($p['desde']) . ' al ' . fecha_dia($p['hasta']);
$personalizado = $periodo === 'personalizado';

// Campo de fecha con su nota de error
$campoFecha = static function (string $nombre, string $etiqueta) use ($campos, $errores, $hoy, $personalizado): string {
    $error = $errores[$nombre] ?? null;
    $id = 'lecturas-' . $nombre;
    return '<div class="ev-field">'
        . '<label class="ev-field-label" for="' . e($id) . '">' . e($etiqueta) . '</label>'
        . '<input type="date" class="form-control' . ($error ? ' is-invalid' : '') . '" id="' . e($id) . '" name="' . e($nombre) . '"'
        . ' value="' . e((string) ($campos[$nombre] ?? '')) . '" max="' . e($hoy) . '" aria-describedby="nota-' . e($id) . '"' . ($error ? ' aria-invalid="true"' : '') . ($personalizado ? '' : ' disabled') . '>'
        . '<div class="ev-field-note' . ($error ? ' is-error' : '') . '" id="nota-' . e($id) . '">'
        . ($error ? '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> ' . e($error) : '') . '</div>'
        . '</div>';
};

// Diferencia contra el periodo comparado: "▲ 12.5 kWh (+8 %)". Más consumo en rojo, menos en verde.
$diferencia = static function (int|float|null $a, int|float|null $b) use ($comparacion): ?string {
    if ($comparacion === null) {
        return null;
    }
    if ($a === null || $b === null) {
        return '<span class="ev-texto-gris">Sin dato para comparar</span>';
    }
    $dif = round((float) $a - (float) $b, 1);
    if ($dif == 0) {
        return '<span class="ev-texto-gris"><i class="fa-solid fa-equals" aria-hidden="true"></i> Igual que el periodo 2</span>';
    }
    $tono = $dif > 0 ? 'danger' : 'success';
    $icono = $dif > 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
    $pct = (float) $b != 0.0 ? ' (' . ($dif > 0 ? '+' : '−') . numero(abs($dif) * 100 / (float) $b) . ' %)' : '';
    return '<span class="fw-semibold ev-tono-texto-' . $tono . '"><i class="fa-solid ' . $icono . '" aria-hidden="true"></i> '
        . ($dif > 0 ? '+' : '−') . numero(abs($dif), 1) . ' kWh' . e($pct) . '</span> <span class="ev-texto-gris">vs. periodo 2</span>';
};
$semanasTexto = static fn (int $n): string => $n . ($n === 1 ? ' semana' : ' semanas');
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Lecturas semanales',
    'subtitulo' => 'Inicio y cierre de cada semana de clases. Las registra el Responsable de lectura desde la app móvil.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<!-- Periodo y comparación, en un solo renglón -->
<div class="ev-card mb-3" data-aos="fade-up">
  <form class="ev-filtro-lecturas" method="get" action="<?= e(url('/lecturas-medidor')) ?>" novalidate data-ev-filtro-periodo>
    <div class="ev-field">
      <label class="ev-field-label" for="lecturas-periodo">Periodo</label>
      <select class="form-select" id="lecturas-periodo" name="periodo" data-ev-periodo>
        <option value=""<?= $periodo === '' ? ' selected' : '' ?>>Últimas 8 semanas</option>
        <?php foreach ($periodos as $clave => $p): ?>
          <option value="<?= e($clave) ?>"<?= $clave === $periodo ? ' selected' : '' ?>><?= e($p['texto']) ?> (<?= e($textoPeriodo($p['fechas'])) ?>)</option>
        <?php endforeach; ?>
        <option value="personalizado"<?= $personalizado ? ' selected' : '' ?>>Fechas personalizadas</option>
      </select>
    </div>
    <div class="ev-filtro-fechas" data-ev-fechas<?= $personalizado ? '' : ' hidden' ?>>
      <?= $campoFecha('desde', 'Desde') ?>
      <?= $campoFecha('hasta', 'Hasta') ?>
    </div>
    <div class="ev-field">
      <label class="ev-field-label" for="lecturas-comparar">Comparar con</label>
      <select class="form-select" id="lecturas-comparar" name="comparar" data-ev-comparar>
        <?php foreach ($opcionesComparar as $valor => $texto): ?>
          <option value="<?= e($valor) ?>"<?= $valor === $comparar ? ' selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Ver</button>
  </form>
  <p class="ev-texto-gris small mb-0 mt-2">
    <?php if ($fechas === null): ?>
      Mostrando las últimas 8 semanas con lecturas<?= $base !== null ? ' (del ' . e($textoPeriodo($base)) . ')' : '' ?>.
    <?php else: ?>
      Semanas de clases que empiezan del <?= e($textoPeriodo($fechas)) ?>. El fin de semana cuenta en la semana de su cierre.
    <?php endif; ?>
    <?php if ($comparado !== null): ?>
      <span class="d-block mt-1">
        <span class="ev-punto ev-punto-p1" aria-hidden="true"></span>Periodo 1: <?= e($textoPeriodo($base)) ?>
        <span class="ms-3"><span class="ev-punto ev-punto-p2" aria-hidden="true"></span>Periodo 2 (<?= e(mb_strtolower($opcionesComparar[$comparar])) ?>): <?= e($textoPeriodo($comparado)) ?></span>
      </span>
    <?php endif; ?>
  </p>
</div>

<?php if ($fechas === null && $comparacion === null): ?>
<div class="row g-3">
  <!-- Esta semana -->
  <div class="col-md-6 col-xl-3">
    <div class="ev-card h-100" data-aos="fade-up">
      <p class="ev-field-label mb-2">Esta semana<?= isset($semanaActual['inicio']) ? ' · ' . e($semanaActual['inicio']['etiqueta']) : '' ?></p>
      <?php foreach (['inicio' => 'Inicio', 'cierre' => 'Cierre'] as $tipo => $texto):
          [$etiqueta, $tono, $icono] = $estadoLectura[$semanaActual[$tipo]['estado'] ?? 'pendiente']; ?>
        <div class="ev-semana-fila">
          <span><?= e($texto) ?></span>
          <?= parcial('insignia', ['texto' => $etiqueta, 'tono' => $tono, 'icono' => $icono]) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-school', 'tono' => 'success', 'valor' => numero($ultimaSemana['semanaKwh'] ?? null, 1), 'unidad' => 'kWh',
        'etiqueta' => 'Última semana de clases' . ($ultimaSemana ? ' (' . $ultimaSemana['etiqueta'] . ')' : ''), 'retraso' => 60]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-moon', 'tono' => 'info', 'valor' => numero($ultimoFinde['finSemanaKwh'] ?? null, 1), 'unidad' => 'kWh',
        'etiqueta' => 'Último fin de semana (umbral ' . numero($umbral, 1) . ' kWh)', 'retraso' => 120]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-chart-simple', 'tono' => 'purple', 'valor' => numero($consumos['promedioSemanaKwh'] ?? null, 1), 'unidad' => 'kWh',
        'etiqueta' => 'Promedio semanal (últimas 8)', 'retraso' => 180]) ?>
  </div>
</div>
<?php elseif ($resumen !== null): ?>
<?php if ($comparacion !== null): ?>
<!-- Al comparar se usan promedios: los periodos pueden tener distinto número de semanas -->
<div class="row g-3">
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-school', 'tono' => 'success', 'valor' => numero($resumen['promedioSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'Promedio por semana de clases (' . $semanasTexto($resumen['semanasClases']) . ')',
        'cambio' => $diferencia($resumen['promedioSemanaKwh'], $r2['promedioSemanaKwh'])]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-moon', 'tono' => 'info', 'valor' => numero($resumen['promedioFinSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'Promedio por fin de semana (' . $resumen['finesSobreUmbral'] . ' sobre el umbral)', 'retraso' => 60,
        'cambio' => $diferencia($resumen['promedioFinSemanaKwh'], $r2['promedioFinSemanaKwh'])]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-arrow-up-wide-short', 'tono' => 'purple', 'valor' => numero($resumen['semanaMayor']['kwh'] ?? null, 1), 'unidad' => 'kWh',
        'etiqueta' => 'Semana de mayor consumo' . (isset($resumen['semanaMayor']) ? ' (' . $resumen['semanaMayor']['etiqueta'] . ')' : ''), 'retraso' => 120,
        'cambio' => $diferencia($resumen['semanaMayor']['kwh'] ?? null, $r2['semanaMayor']['kwh'] ?? null)]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-bolt', 'tono' => 'amber', 'valor' => numero($resumen['totalKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'Total del periodo (' . $semanasTexto($resumen['semanasClases']) . '; periodo 2: ' . $r2['semanasClases'] . ')', 'retraso' => 180,
        'cambio' => $diferencia($resumen['totalKwh'], $r2['semanasClases'] > 0 ? $r2['totalKwh'] : null)]) ?>
  </div>
</div>
<?php else: ?>
<div class="row g-3">
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-school', 'tono' => 'success', 'valor' => numero($resumen['totalSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'En semanas de clases (' . $semanasTexto($resumen['semanasClases']) . ')']) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-moon', 'tono' => 'info', 'valor' => numero($resumen['totalFinSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'En fines de semana (' . $resumen['finesSobreUmbral'] . ' sobre el umbral)', 'retraso' => 60]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-chart-simple', 'tono' => 'purple', 'valor' => numero($resumen['promedioSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'Promedio por semana de clases', 'retraso' => 120]) ?>
  </div>
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-bolt', 'tono' => 'amber', 'valor' => numero($resumen['totalKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'Total del periodo', 'retraso' => 180]) ?>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($semanas !== [] || ($comparacion['semanas'] ?? []) !== []): ?>
<script type="application/json" data-ev-datos="consumos"><?= json_pagina($consumos) ?></script>
<?php if ($comparacion !== null): ?>
<script type="application/json" data-ev-datos="comparacion"><?= json_pagina([
    'p1' => ['nombre' => 'Periodo 1', 'texto' => $textoPeriodo($base), 'semanas' => $semanas],
    'p2' => ['nombre' => 'Periodo 2', 'texto' => $textoPeriodo($comparado), 'semanas' => $comparacion['semanas']],
]) ?></script>
<?php endif; ?>
<div class="row g-3 mt-0">
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Consumo por semana de clases</h2>
      <p class="page-subtitulo mb-3"><?= $comparacion !== null
          ? 'Del inicio al cierre de clases, periodo 1 contra periodo 2 en orden: la semana 1 es la primera de cada periodo.'
          : 'Del inicio al cierre de clases. La línea es el promedio' . ($fechas !== null ? ' del periodo' : '') . '.' ?></p>
      <div class="ev-grafica"><canvas data-ev-grafica="semanas" role="img" aria-label="Gráfica del consumo de cada semana de clases"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up" data-aos-delay="80">
      <h2 class="chart-titulo">Consumo de fin de semana</h2>
      <p class="page-subtitulo mb-3"><?= $comparacion !== null
          ? 'Del cierre de clases al inicio de la semana siguiente, periodo 1 contra periodo 2. La línea es el umbral de consumo fantasma.'
          : 'Del cierre de clases al inicio de la semana siguiente. La línea es el umbral de consumo fantasma.' ?></p>
      <div class="ev-grafica"><canvas data-ev-grafica="findes" role="img" aria-label="Gráfica del consumo de cada fin de semana"></canvas></div>
    </div>
  </div>
</div>
<?php elseif ($fechas !== null): ?>
<div class="ev-card mt-3">
  <?= parcial('estado_vacio', ['icono' => 'fa-calendar-xmark', 'titulo' => 'No hay consumos en este periodo',
      'mensaje' => 'Para calcular una semana se necesitan sus lecturas de inicio y cierre. Prueba con otro periodo.']) ?>
</div>
<?php endif; ?>

<!-- Historial de lecturas -->
<div class="ev-card ev-card-sin-relleno mt-3" data-aos="fade-up">
 <div class="ev-tabla-cabecera">
  <h2 class="chart-titulo mb-0">Historial de lecturas<?= $fechas !== null ? ' del periodo' : '' ?></h2>
  <form method="get" action="<?= e(url('/lecturas-medidor')) ?>" data-ev-filtro-vivo="#resultados-lecturas" class="ev-segmentado" role="radiogroup" aria-label="Tipo de lectura">
    <?php foreach ($consulta as $campo => $valor): ?>
      <input type="hidden" name="<?= e($campo) ?>" value="<?= e($valor) ?>">
    <?php endforeach; ?>
    <?php foreach (['' => 'Todas'] + $tipos as $valor => $texto): $id = 'tipo-' . ($valor === '' ? 'todas' : $valor); ?>
      <input type="radio" class="btn-check" name="tipo" id="<?= e($id) ?>" value="<?= e($valor) ?>"<?= (string) $filtros['tipo'] === (string) $valor ? ' checked' : '' ?>>
      <label for="<?= e($id) ?>"><?= e($texto) ?></label>
    <?php endforeach; ?>
    <noscript><button type="submit" class="btn btn-ev-secondary btn-sm">Ver</button></noscript>
  </form>
 </div>
 <div id="resultados-lecturas" data-ev-resultados aria-live="polite">
  <?php if ($resultado['elementos'] === []): ?>
    <?= parcial('estado_vacio', [
        'icono'   => $hayFiltros ? 'fa-magnifying-glass' : 'fa-gauge-high',
        'titulo'  => $hayFiltros ? 'No hay lecturas con estos filtros' : 'Aún no hay lecturas',
        'mensaje' => $hayFiltros ? 'Prueba con otra opción u otro periodo.' : 'Aparecerán aquí cuando el Responsable de lectura las registre desde la app móvil.',
    ]) ?>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover ev-table ev-tabla-centrada">
      <thead><tr><th scope="col">Fecha y hora</th><th scope="col">Tipo</th><th scope="col">Lectura (kWh)</th><th scope="col">Captura</th></tr></thead>
      <tbody>
      <?php foreach ($resultado['elementos'] as $l): ?>
        <tr>
          <td class="fw-semibold"><?= e(fecha_local($l['capturadaEn'], true)) ?></td>
          <td><?= parcial('insignia', $l['tipo'] === 'inicio'
              ? ['texto' => 'Inicio', 'tono' => 'success', 'icono' => 'fa-sun']
              : ['texto' => 'Cierre', 'tono' => 'purple', 'icono' => 'fa-moon']) ?></td>
          <td>
            <span class="fw-semibold"><?= numero($l['valorKwh'], 1) ?></span>
            <?php if ($l['esAtipica']): ?><span class="d-block"><?= parcial('insignia', ['texto' => 'Atípica', 'tono' => 'amber', 'icono' => 'fa-triangle-exclamation']) ?></span><?php endif; ?>
          </td>
          <td><?= parcial('insignia', $l['metodo'] === 'ocr'
              ? ['texto' => 'Foto', 'tono' => 'info', 'icono' => 'fa-camera']
              : ['texto' => 'Manual', 'tono' => 'gray', 'icono' => 'fa-keyboard']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?= parcial('paginacion', [
      'pagina' => (int) $resultado['pagina'], 'totalPaginas' => (int) $resultado['totalPaginas'], 'total' => (int) $resultado['total'],
      'porPagina' => (int) $resultado['porPagina'], 'ruta' => '/lecturas-medidor', 'consulta' => $filtros + $consulta,
  ]) ?>
 </div>
</div>
