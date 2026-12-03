<?php
/**
 * Recibos CFE (solo lectura, los captura la app de escritorio).
 *
 * @var ?array $cfe  @var list<array{etiqueta: string, tarifa: string, kwh: float, monto: float}> $serie
 * @var ?array $alerta  @var array $flash
 */
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Recibos CFE',
    'subtitulo' => $cfe ? $cfe['total'] . ' recibos bimestrales capturados en la app de escritorio.' : 'Consumo y monto de cada recibo.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($cfe !== null && $cfe['total'] === 0): ?>
  <div class="ev-card"><?= parcial('estado_vacio', ['icono' => 'fa-file-invoice-dollar', 'titulo' => 'Aún no hay recibos CFE registrados', 'mensaje' => 'Los recibos se capturan en la app de escritorio.']) ?></div>
<?php elseif ($cfe !== null): ?>

<div class="row g-3 mb-3">
  <div class="col-md-4"><?= parcial('statcard', ['icono' => 'fa-chart-simple', 'tono' => 'success', 'valor' => numero($cfe['promedioKwh']), 'unidad' => 'kWh', 'etiqueta' => 'Consumo promedio por recibo']) ?></div>
  <div class="col-md-4"><?= parcial('statcard', ['icono' => 'fa-money-bill-wave', 'tono' => 'purple', 'valor' => pesos($cfe['promedioMonto']), 'etiqueta' => 'Monto promedio por recibo', 'retraso' => 60]) ?></div>
  <div class="col-md-4"><?= parcial('statcard', ['icono' => 'fa-tag', 'tono' => 'info', 'valor' => pesos($cfe['precioMedioKwh']), 'unidad' => 'por kWh', 'etiqueta' => 'Precio medio pagado', 'retraso' => 120]) ?></div>
</div>

<script type="application/json" data-ev-datos="recibos"><?= json_pagina($serie) ?></script>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up">
      <h2 class="chart-titulo">Consumo real</h2>
      <p class="page-subtitulo mb-3">kWh de <?= count($serie) === 1 ? 'el último recibo' : 'los últimos ' . count($serie) . ' recibos' ?>.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="recibos-kwh" role="img" aria-label="Gráfica del consumo real de cada recibo"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="ev-card h-100" data-aos="fade-up" data-aos-delay="80">
      <h2 class="chart-titulo">Monto pagado</h2>
      <p class="page-subtitulo mb-3">Pesos de <?= count($serie) === 1 ? 'el último recibo' : 'los últimos ' . count($serie) . ' recibos' ?>.</p>
      <div class="ev-grafica"><canvas data-ev-grafica="recibos-monto" role="img" aria-label="Gráfica del monto pagado en cada recibo"></canvas></div>
    </div>
  </div>
</div>
<?php endif; ?>
