<?php
/**
 * Alertas de consumo (las genera el servidor al registrar lecturas; Guía 9.6).
 * No se atienden en el sistema: se revisan y se marcan como vistas.
 *
 * @var array $filtros  @var array $resultado  @var int $nuevas  @var ?array $alerta  @var array $flash
 */
$tipos = [
    'fantasma' => ['Consumo fantasma', 'amber', 'fa-ghost'],
    'excesivo' => ['Consumo excesivo', 'danger', 'fa-fire'],
];
$estados = ['nueva' => 'Nuevas', 'vista' => 'Vistas'];
$hayFiltros = array_filter($filtros) !== [];
$consulta = http_build_query(array_filter($filtros + ['pagina' => (int) $resultado['pagina'] > 1 ? $resultado['pagina'] : null]));
$acciones = '<a class="btn btn-ev-secondary" href="' . e(url('/umbrales')) . '"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Umbrales de alerta</a>';
if ($nuevas > 0) {
    $acciones .= '<form method="post" action="' . e(url('/alertas/vistas')) . '">' . campo_csrf()
        . '<button type="submit" class="btn btn-ev-primary"><i class="fa-solid fa-check-double" aria-hidden="true"></i> Marcar todas como vistas</button></form>';
}
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Alertas',
    'subtitulo' => 'Fantasma: el fin de semana pasa del umbral. Excesivo: una semana de clases supera el promedio histórico.',
    'acciones'  => $acciones,
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<form class="ev-card mb-3" method="get" action="<?= e(url('/alertas')) ?>" role="search" data-ev-filtro-vivo="#resultados-alertas">
  <div class="row g-3 align-items-end">
    <div class="col-sm-6 col-md-4">
      <?= parcial('campo', ['nombre' => 'tipo', 'id' => 'filtro-tipo', 'etiqueta' => 'Tipo', 'tipo' => 'select', 'icono' => 'fa-filter',
          'opciones' => array_map(static fn (array $t): string => $t[0], $tipos), 'opcionVacia' => 'Todas', 'valor' => $filtros['tipo'], 'sinOpcional' => true]) ?>
    </div>
    <div class="col-sm-6 col-md-4">
      <?= parcial('campo', ['nombre' => 'estado', 'id' => 'filtro-estado', 'etiqueta' => 'Estado', 'tipo' => 'select', 'icono' => 'fa-eye',
          'opciones' => $estados, 'opcionVacia' => 'Todas', 'valor' => $filtros['estado'], 'sinOpcional' => true]) ?>
    </div>
    <div class="col-md-4 d-flex gap-2 pb-3">
      <noscript><button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filtrar</button></noscript>
      <a class="btn btn-ev-texto" href="<?= e(url('/alertas')) ?>" data-ev-limpiar-filtros<?= $hayFiltros ? '' : ' hidden' ?>><i class="fa-solid fa-xmark" aria-hidden="true"></i> Quitar filtros</a>
    </div>
  </div>
</form>

<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
 <div id="resultados-alertas" data-ev-resultados aria-live="polite">
  <?php if ($resultado['elementos'] === []): ?>
    <?= parcial('estado_vacio', [
        'icono'   => $hayFiltros ? 'fa-magnifying-glass' : 'fa-circle-check',
        'titulo'  => $hayFiltros ? 'Ninguna alerta coincide con los filtros' : 'Sin alertas',
        'mensaje' => $hayFiltros ? 'Prueba con otros filtros o quítalos.' : 'Cuando un fin de semana o una semana de clases pase de los umbrales, aparecerá aquí.',
    ]) ?>
  <?php else: ?>
  <ul class="ev-lista-alertas">
    <?php foreach ($resultado['elementos'] as $a): [$textoTipo, $tonoTipo, $iconoTipo] = $tipos[$a['tipo']]; $esNueva = $a['estado'] === 'nueva'; ?>
      <li class="ev-alerta-item<?= $esNueva ? ' nueva' : '' ?>">
        <span class="ev-alerta-icono ev-tono-<?= e($tonoTipo) ?>"><i class="fa-solid <?= e($iconoTipo) ?>" aria-hidden="true"></i></span>
        <div class="ev-min-0 flex-grow-1">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ev-persona-nombre"><?= e($textoTipo) ?></span>
            <?= parcial('insignia', $esNueva
                ? ['texto' => 'Nueva', 'tono' => 'purple', 'icono' => 'fa-circle']
                : ['texto' => 'Vista', 'tono' => 'gray', 'icono' => 'fa-eye']) ?>
            <span class="ev-persona-sub">Detectada el <?= e(fecha_local($a['creadaEn'], true)) ?></span>
          </div>
          <p class="mb-2"><?= e($a['mensaje']) ?></p>
          <div class="ev-alerta-cifras">
            <span><strong><?= numero($a['consumoKwh'], 1) ?> kWh</strong> consumidos</span>
            <span><?= $a['tipo'] === 'fantasma' ? 'Umbral' : 'Promedio' ?>: <strong><?= numero($a['referenciaKwh'], 1) ?> kWh</strong></span>
            <?php if ($a['referenciaKwh']): ?><span><strong>+<?= numero(($a['consumoKwh'] - $a['referenciaKwh']) / $a['referenciaKwh'] * 100, 0) ?> %</strong></span><?php endif; ?>
            <?php if (!$esNueva && $a['vistaPor']): ?><span><i class="fa-regular fa-eye" aria-hidden="true"></i> Vista por <?= e($a['vistaPor']) ?>, <?= e(fecha_local($a['vistaEn'], true)) ?></span><?php endif; ?>
          </div>
        </div>
        <?php if ($esNueva): ?>
          <form method="post" action="<?= e(url('/alertas/' . $a['id'] . '/vista')) ?>">
            <?= campo_csrf() ?>
            <input type="hidden" name="volver" value="<?= e($consulta) ?>">
            <button type="submit" class="btn btn-ev-secondary btn-sm text-nowrap"><i class="fa-solid fa-eye" aria-hidden="true"></i> Marcar como vista</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?= parcial('paginacion', [
      'pagina' => (int) $resultado['pagina'], 'totalPaginas' => (int) $resultado['totalPaginas'], 'total' => (int) $resultado['total'],
      'porPagina' => (int) $resultado['porPagina'], 'ruta' => '/alertas', 'consulta' => $filtros,
  ]) ?>
 </div>
</div>
