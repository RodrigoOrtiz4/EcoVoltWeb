<?php
/**
 * Lecturas semanales del medidor (solo lectura: las registra el Responsable de lectura en la app móvil).
 * El inicio se toma al empezar las clases de la semana y el cierre al terminarlas; con feriados
 * no siempre caen en lunes y viernes.
 *
 * Arriba se elige el periodo (las últimas 8 semanas, un bloque —mes, bimestre, trimestre, cuatrimestre,
 * semestre o año— o fechas), como en las estadísticas de reportes. Las tarjetas, las gráficas y el
 * historial son de ese periodo. Al final, después del historial, se compara con otro periodo (un bloque
 * o fechas): tabla de diferencias y gráfica semana por semana.
 *
 * @var array $filtros  @var array $resultado  @var ?array $consumos  @var ?array $comparacion  @var ?array $estadoSemanas
 * @var array $periodos  @var ?string $periodoActivo  @var array $campos  @var ?array $fechas  @var array $sugerencias
 * @var array $errores  @var string $hoy  @var ?array $alerta  @var array $flash
 */
$tipos = ['inicio' => 'Inicio de clases', 'cierre' => 'Cierre de clases'];
$hayFiltros = array_filter($filtros) !== [] || $fechas !== null;
$semanaActual = $estadoSemanas['semanaActual'] ?? [];
$semanas = $consumos['semanas'] ?? [];
$resumen = $consumos['resumen'] ?? null;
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
$enlace = static fn (array $consulta, string $ancla = ''): string => url('/lecturas-medidor' . ($consulta === [] ? '' : '?' . http_build_query($consulta)) . $ancla);
// El periodo principal tal como se eligió (un bloque o fechas), para que su opción siga marcada
$consultaPrincipal = $periodoActivo !== null ? ['periodo' => $periodoActivo] : ($fechas ?? []);
// La comparación activa se conserva al cambiar de página o de tipo en el historial
$compararActivo = $comparacion !== null ? ['compararDesde' => $comparacion['periodo']['desde'], 'compararHasta' => $comparacion['periodo']['hasta']] : [];

// Campo de fecha con su nota de error (mismo diseño que las estadísticas de reportes)
$campoFecha = static function (string $nombre, string $etiqueta) use ($campos, $errores, $hoy): string {
    $error = $errores[$nombre] ?? null;
    $id = 'lecturas-' . $nombre;
    return '<div class="ev-field">'
        . '<label class="ev-field-label" for="' . e($id) . '">' . e($etiqueta) . '</label>'
        . '<input type="date" class="form-control' . ($error ? ' is-invalid' : '') . '" id="' . e($id) . '" name="' . e($nombre) . '"'
        . ' value="' . e((string) ($campos[$nombre] ?? '')) . '" max="' . e($hoy) . '" aria-describedby="nota-' . e($id) . '"' . ($error ? ' aria-invalid="true"' : '') . '>'
        . '<div class="ev-field-note' . ($error ? ' is-error' : '') . '" id="nota-' . e($id) . '">'
        . ($error ? '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> ' . e($error) : '') . '</div>'
        . '</div>';
};

// Diferencia del periodo 1 respecto al 2: "+12.5 kWh (+8 %)". Más consumo en rojo, menos en verde.
$diferencia = static function (int|float|null $a, int|float|null $b, int $decimales = 1, string $unidad = ' kWh', bool $conColor = true): string {
    if ($a === null || $b === null) {
        return '<span class="ev-texto-gris">—</span>';
    }
    $dif = round((float) $a - (float) $b, $decimales);
    if ($dif == 0) {
        return '<span class="ev-texto-gris"><i class="fa-solid fa-equals" aria-hidden="true"></i> Igual</span>';
    }
    $tono = !$conColor ? 'gray' : ($dif > 0 ? 'danger' : 'success');
    $icono = $dif > 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
    $pct = (float) $b != 0.0 ? ' (' . ($dif > 0 ? '+' : '−') . numero(abs($dif) * 100 / (float) $b) . ' %)' : '';
    return '<span class="fw-semibold ev-tono-texto-' . $tono . '"><i class="fa-solid ' . $icono . '" aria-hidden="true"></i> '
        . ($dif > 0 ? '+' : '−') . numero(abs($dif), $decimales) . e($unidad) . '</span>'
        . '<span class="ev-texto-gris small">' . $pct . '</span>';
};
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Lecturas semanales',
    'subtitulo' => 'Inicio y cierre de cada semana de clases. Las registra el Responsable de lectura desde la app móvil.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<!-- Periodo a consultar (como en las estadísticas de reportes) -->
<div class="ev-card mb-3" data-aos="fade-up">
  <form class="ev-periodo" method="get" action="<?= e(url('/lecturas-medidor')) ?>" novalidate>
    <div>
      <span class="ev-field-label">Periodo</span>
      <div class="ev-chips" role="group" aria-label="Periodos frecuentes">
        <a class="ev-chip ev-chip-boton<?= $fechas === null ? ' activo' : '' ?>" href="<?= e($enlace([])) ?>"<?= $fechas === null ? ' aria-current="true"' : '' ?>>Últimas 8 semanas</a>
        <?php foreach ($periodos as $clave => $p): ?>
          <a class="ev-chip ev-chip-boton<?= $clave === $periodoActivo ? ' activo' : '' ?>" href="<?= e($enlace(['periodo' => $clave])) ?>"
             title="<?= e($textoPeriodo($p['fechas'])) ?>"<?= $clave === $periodoActivo ? ' aria-current="true"' : '' ?>><?= e($p['texto']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="ev-periodo-fechas">
      <?= $campoFecha('desde', 'Desde') ?>
      <?= $campoFecha('hasta', 'Hasta') ?>
      <button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Ver</button>
    </div>
  </form>
  <p class="ev-texto-gris small mb-0 mt-2">
    <?= $fechas === null
        ? 'Mostrando las últimas 8 semanas con lecturas.'
        : 'Semanas de clases que empiezan del ' . e($textoPeriodo($fechas)) . '. El fin de semana cuenta en la semana de su cierre.' ?>
  </p>
</div>

<?php if ($fechas === null): ?>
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
<div class="row g-3">
  <div class="col-md-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-school', 'tono' => 'success', 'valor' => numero($resumen['totalSemanaKwh'], 1), 'unidad' => 'kWh',
        'etiqueta' => 'En semanas de clases (' . $resumen['semanasClases'] . ($resumen['semanasClases'] === 1 ? ' semana' : ' semanas') . ')']) ?>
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

<?php if ($semanas !== []): ?>
<script type="application/json" data-ev-datos="consumos"><?= json_pagina($consumos) ?></script>
<div class="row g-3 mt-0">
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Consumo por semana de clases<?= $comparacion !== null ? ' · Periodo 1' : '' ?></h2>
      <p class="page-subtitulo mb-3">Del inicio al cierre de clases. La línea es el promedio<?= $fechas !== null ? ' del periodo' : '' ?>.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="semanas" role="img" aria-label="Gráfica del consumo de cada semana de clases"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up" data-aos-delay="80">
      <h2 class="chart-titulo">Consumo de fin de semana<?= $comparacion !== null ? ' · Periodo 1' : '' ?></h2>
      <p class="page-subtitulo mb-3">Del cierre de clases al inicio de la semana siguiente. La línea es el umbral de consumo fantasma.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="findes" role="img" aria-label="Gráfica del consumo de cada fin de semana"></canvas></div>
    </div>
  </div>
</div>
<?php elseif ($fechas !== null): ?>
<div class="ev-card mt-3">
  <?= parcial('estado_vacio', ['icono' => 'fa-calendar-xmark', 'titulo' => 'No hay consumos en este periodo',
      'mensaje' => 'Para calcular una semana se necesitan sus lecturas de inicio y cierre. Prueba con otras fechas.']) ?>
</div>
<?php endif; ?>

<!-- Historial de lecturas -->
<div class="ev-card ev-card-sin-relleno mt-3" data-aos="fade-up">
 <div class="ev-tabla-cabecera">
  <h2 class="chart-titulo mb-0">Historial de lecturas<?= $fechas !== null ? ' del periodo' : '' ?></h2>
  <form method="get" action="<?= e(url('/lecturas-medidor')) ?>" data-ev-filtro-vivo="#resultados-lecturas" class="ev-segmentado" role="radiogroup" aria-label="Tipo de lectura">
    <?php foreach ($consultaPrincipal + $compararActivo as $campo => $valor): ?>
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
      'porPagina' => (int) $resultado['porPagina'], 'ruta' => '/lecturas-medidor', 'consulta' => $filtros + $consultaPrincipal + $compararActivo,
  ]) ?>
 </div>
</div>

<!-- Comparar con otro periodo: un bloque o fechas -->
<section class="ev-card ev-card-sin-relleno mt-3" id="comparar" aria-labelledby="titulo-comparar" data-aos="fade-up">
  <div class="ev-tabla-cabecera">
    <div>
      <h2 class="chart-titulo mb-1" id="titulo-comparar">Comparar con otro periodo</h2>
      <p class="page-subtitulo mb-0"><?= $fechas === null
          ? 'Primero elige arriba el periodo que quieres consultar (un bloque o fechas); después compáralo aquí con otro.'
          : 'Periodo 1: del ' . e($textoPeriodo($fechas)) . '. Elige con qué compararlo.' ?></p>
    </div>
    <?php if ($comparacion !== null): ?>
      <a class="btn btn-ev-secondary btn-sm" href="<?= e($enlace($consultaPrincipal)) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Quitar comparación</a>
    <?php endif; ?>
  </div>
  <?php if ($fechas !== null): ?>
  <div class="px-3 pb-3 px-md-4 pb-md-4">
    <form class="ev-periodo" method="get" action="<?= e(url('/lecturas-medidor') . '#comparar') ?>" novalidate>
      <?php foreach ($consultaPrincipal as $campo => $valor): ?>
        <input type="hidden" name="<?= e($campo) ?>" value="<?= e($valor) ?>">
      <?php endforeach; ?>
      <div>
        <span class="ev-field-label">Periodo 2</span>
        <div class="ev-chips" role="group" aria-label="Comparar rápido con">
          <?php foreach ($sugerencias as $sug):
              $activo = $comparacion !== null && $comparacion['periodo'] == $sug['fechas']; ?>
            <a class="ev-chip ev-chip-boton<?= $activo ? ' activo' : '' ?>"<?= $activo ? ' aria-current="true"' : '' ?>
               href="<?= e($enlace($consultaPrincipal + ['compararDesde' => $sug['fechas']['desde'], 'compararHasta' => $sug['fechas']['hasta']], '#comparar')) ?>"
               title="<?= e($textoPeriodo($sug['fechas'])) ?>"><?= e($sug['texto']) ?> <span class="ev-texto-gris">(<?= e($textoPeriodo($sug['fechas'])) ?>)</span></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="ev-periodo-fechas">
        <?= $campoFecha('compararDesde', 'Desde') ?>
        <?= $campoFecha('compararHasta', 'Hasta') ?>
        <button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-code-compare" aria-hidden="true"></i> Comparar</button>
      </div>
    </form>
  </div>
  <?php elseif (isset($errores['compararDesde'])): ?>
    <p class="px-3 pb-3 px-md-4 mb-0 ev-tono-texto-danger"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($errores['compararDesde']) ?></p>
  <?php endif; ?>
<?php if ($comparacion !== null && $resumen !== null):
    $r1 = $resumen;
    $r2 = $comparacion['resumen'];
    $p1 = $textoPeriodo($fechas);
    $p2 = $textoPeriodo($comparacion['periodo']);
    $filas = [
        ['Consumo en semanas de clases', $r1['totalSemanaKwh'], $r2['totalSemanaKwh']],
        ['Consumo en fines de semana', $r1['totalFinSemanaKwh'], $r2['totalFinSemanaKwh']],
        ['Consumo total', $r1['totalKwh'], $r2['totalKwh']],
        ['Promedio por semana de clases', $r1['promedioSemanaKwh'], $r2['promedioSemanaKwh']],
        ['Promedio por fin de semana', $r1['promedioFinSemanaKwh'], $r2['promedioFinSemanaKwh']],
    ];
    $semanaMayor = static fn (?array $s): string => $s === null ? '—' : numero($s['kwh'], 1) . ' kWh <span class="ev-texto-gris small d-block">' . e($s['etiqueta']) . '</span>';
?>
<script type="application/json" data-ev-datos="comparacion"><?= json_pagina([
    'p1' => ['nombre' => 'Periodo 1', 'texto' => $p1, 'semanas' => $semanas],
    'p2' => ['nombre' => 'Periodo 2', 'texto' => $p2, 'semanas' => $comparacion['semanas']],
]) ?></script>
<div class="ev-comparar-resultado">
  <p class="page-subtitulo px-3 px-md-4 mb-2">Los totales dependen de cuántas semanas tiene cada periodo; para comparar periodos de distinto tamaño, fíjate en los promedios.</p>
  <div class="table-responsive">
    <table class="table ev-table ev-tabla-comparar">
      <thead>
        <tr>
          <th scope="col">Concepto</th>
          <th scope="col"><span class="ev-punto ev-punto-p1" aria-hidden="true"></span>Periodo 1<span class="d-block fw-normal small"><?= e($p1) ?></span></th>
          <th scope="col"><span class="ev-punto ev-punto-p2" aria-hidden="true"></span>Periodo 2<span class="d-block fw-normal small"><?= e($p2) ?></span></th>
          <th scope="col">Diferencia<span class="d-block fw-normal small">del periodo 1 respecto al 2</span></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($filas as [$concepto, $a, $b]): ?>
        <tr>
          <th scope="row" class="fw-semibold"><?= e($concepto) ?></th>
          <td><?= $a === null ? '—' : numero($a, 1) . ' kWh' ?></td>
          <td><?= $b === null ? '—' : numero($b, 1) . ' kWh' ?></td>
          <td><?= $diferencia($a, $b) ?></td>
        </tr>
      <?php endforeach; ?>
        <tr>
          <th scope="row" class="fw-semibold">Semana de mayor consumo</th>
          <td><?= $semanaMayor($r1['semanaMayor']) ?></td>
          <td><?= $semanaMayor($r2['semanaMayor']) ?></td>
          <td><?= $diferencia($r1['semanaMayor']['kwh'] ?? null, $r2['semanaMayor']['kwh'] ?? null) ?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <?php if ($semanas !== [] || $comparacion['semanas'] !== []): ?>
  <div class="px-3 pb-3 px-md-4 pb-md-4">
    <h3 class="chart-titulo mt-2">Semana por semana</h3>
    <p class="page-subtitulo mb-3">Consumo de cada semana de clases en orden: la semana 1 es la primera de cada periodo.</p>
    <div class="ev-grafica"><canvas data-ev-grafica="comparar" role="img" aria-label="Gráfica que compara el consumo de cada semana de clases del periodo 1 y del periodo 2"></canvas></div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
</section>
