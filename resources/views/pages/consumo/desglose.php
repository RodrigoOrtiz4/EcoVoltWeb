<?php
/**
 * Desglose de carga (solo lectura, lo analiza la app de escritorio).
 *
 * @var ?array $desglose  @var list<array> $areas  @var list<array> $activos  @var array $paginacion
 * @var ?array $alerta  @var array $flash
 */
$estadosVida = [
    'buena'      => ['texto' => 'En buen estado', 'tono' => 'success', 'icono' => 'fa-circle-check'],
    'reemplazar' => ['texto' => 'Reemplazar pronto', 'tono' => 'amber', 'icono' => 'fa-clock'],
    'vencida'    => ['texto' => 'Vida útil vencida', 'tono' => 'danger', 'icono' => 'fa-triangle-exclamation'],
];
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Desglose de carga',
    'subtitulo' => $desglose
        ? 'Consumo esperado por bimestre según el inventario: ' . numero($desglose['totalKwh']) . ' kWh en ' . $desglose['totalActivos'] . ' activos (' . numero($desglose['totalEquipos']) . ' equipos).'
        : 'Consumo esperado por área y por activo.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($desglose !== null && $desglose['activos'] === []): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-plug', 'titulo' => 'Aún no hay activos registrados', 'mensaje' => 'Los activos se registran en la app de escritorio.']) ?></div>
<?php elseif ($desglose !== null): ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Consumo por área</h2>
      <p class="page-subtitulo mb-3">Las <?= count($areas) ?> áreas con más consumo esperado por bimestre.</p>
      <div class="ev-grafica ev-grafica-areas" style="--ev-filas: <?= count($areas) ?>"><canvas data-ev-grafica="areas" role="img" aria-label="Gráfica de consumo esperado por área"></canvas></div>
      <script type="application/json" data-ev-datos="areas"><?= json_pagina($areas) ?></script>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="ev-card h-100" data-aos="fade-up" data-aos-delay="80">
      <h2 class="chart-titulo">Vida útil de los activos</h2>
      <p class="page-subtitulo mb-3">Se marca "Reemplazar pronto" cuando queda 15 % o menos.</p>
      <div class="d-grid gap-2">
        <?php foreach ($estadosVida as $clave => $ev): ?>
          <div class="ev-vida">
            <span class="ev-statcard-icono ev-tono-<?= e($ev['tono']) ?>"><i class="fa-solid <?= e($ev['icono']) ?>" aria-hidden="true"></i></span>
            <span class="flex-grow-1"><?= e($ev['texto']) ?></span>
            <strong><?= (int) $desglose['vidaUtil'][$clave] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Activos de mayor a menor consumo -->
<div class="ev-card ev-card-sin-relleno mt-3" data-aos="fade-up">
  <div class="px-3 pt-3 mb-2">
    <h2 class="chart-titulo">Activos de mayor a menor consumo</h2>
    <p class="page-subtitulo">Consumo esperado por bimestre y su parte del total de la escuela.</p>
  </div>
  <div id="resultados-activos" data-ev-resultados aria-live="polite">
    <div class="table-responsive">
      <table class="table table-hover ev-table">
        <thead><tr><th scope="col">Activo</th><th scope="col">Área</th><th scope="col" class="text-center">Cantidad</th><th scope="col" class="text-center">kWh / bimestre</th><th scope="col" class="ev-col-barra">% del total</th><th scope="col">Vida útil</th></tr></thead>
        <tbody>
        <?php foreach ($activos as $a): $ev = $estadosVida[$a['vidaUtil']['estado']]; ?>
          <tr>
            <td><span class="ev-persona-nombre d-block"><?= e($a['nombre']) ?></span><span class="ev-persona-sub"><?= e($a['tipo']['nombre']) ?></span></td>
            <td><?= e($a['area']['nombre']) ?></td>
            <td class="text-center"><?= (int) $a['cantidad'] ?></td>
            <td class="text-center fw-semibold"><?= numero($a['kwh'], 1) ?></td>
            <td class="ev-col-barra"><div class="ev-barra-porcentaje"><span style="width: <?= min(100, (float) $a['porcentajeTotal']) ?>%"></span></div><span class="ev-persona-sub"><?= numero($a['porcentajeTotal'], 1) ?> %</span></td>
            <td><?= parcial('insignia', ['texto' => $ev['texto'], 'tono' => $ev['tono']]) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= parcial('paginacion', $paginacion) ?>
  </div>
</div>
<?php endif; ?>
