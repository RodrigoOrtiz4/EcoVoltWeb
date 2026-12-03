<?php
/**
 * Reportes de desperdicio y fallas (RF-022): los envía cualquier usuario desde la app móvil.
 *
 * @var array $filtros  @var array $resultado  @var array<string, int> $resumen
 * @var array<int, string> $areas  @var ?array $alerta  @var array $flash
 */
$opciones = ['' => ['Todos', array_sum($resumen)]];
foreach (['recibido' => 'Recibidos', 'en_atencion' => 'En atención', 'resuelto' => 'Resueltos', 'descartado' => 'Descartados'] as $clave => $texto) {
    $opciones[$clave] = [$texto, $resumen[$clave] ?? 0];
}
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Reportes',
    'subtitulo' => 'Desperdicios y fallas que la comunidad escolar reporta desde la app móvil, con foto y área.',
]) ?>

<?= parcial('reportes_secciones', ['activa' => 'lista']) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
  <form class="ev-tabla-cabecera" method="get" action="<?= e(url('/reportes')) ?>" data-ev-filtro-vivo="#resultados-reportes" role="search">
    <div class="ev-segmentado ev-segmentado-largo" role="radiogroup" aria-label="Estatus">
      <?php foreach ($opciones as $valor => [$texto, $cuantos]): $id = 'estatus-' . ($valor === '' ? 'todos' : $valor); ?>
        <input type="radio" class="btn-check" name="estatus" id="<?= e($id) ?>" value="<?= e($valor) ?>"<?= (string) $filtros['estatus'] === (string) $valor ? ' checked' : '' ?>>
        <label for="<?= e($id) ?>"><?= e($texto) ?> <span class="ev-segmentado-cuenta"><?= (int) $cuantos ?></span></label>
      <?php endforeach; ?>
    </div>
    <div class="ev-filtro-compacto">
      <label class="visually-hidden" for="filtro-tipo">Tipo</label>
      <select class="form-select" id="filtro-tipo" name="tipo">
        <option value="">Todos los tipos</option>
        <?php foreach (['desperdicio', 'falla'] as $tipo): ?>
          <option value="<?= e($tipo) ?>"<?= (string) ($filtros['tipo'] ?? '') === $tipo ? ' selected' : '' ?>><?= e(texto('tipo_reporte', $tipo)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="ev-filtro-compacto">
      <label class="visually-hidden" for="filtro-area">Área</label>
      <select class="form-select" id="filtro-area" name="area">
        <option value="">Todas las áreas</option>
        <?php foreach ($areas as $id => $nombre): ?>
          <option value="<?= (int) $id ?>"<?= (string) $filtros['area'] === (string) $id ? ' selected' : '' ?>><?= e($nombre) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-ev-secondary btn-sm">Ver</button></noscript>
  </form>

  <div id="resultados-reportes" data-ev-resultados aria-live="polite">
    <?php if ($resultado['elementos'] === []): ?>
      <?= parcial('estado_vacio', [
          'icono'   => array_filter($filtros) !== [] ? 'fa-magnifying-glass' : 'fa-clipboard-list',
          'titulo'  => array_filter($filtros) !== [] ? 'No hay reportes con esos filtros' : 'Aún no hay reportes',
          'mensaje' => array_filter($filtros) !== [] ? 'Prueba con otro estatus, tipo o área.' : 'Aparecerán aquí cuando alguien envíe un reporte desde la app móvil.',
      ]) ?>
    <?php else: ?>
    <ul class="ev-lista-reportes">
      <?php foreach ($resultado['elementos'] as $r): ?>
        <li>
          <a class="ev-reporte-item" href="<?= e(url('/reportes/' . $r['id'])) ?>">
            <?php if ($r['tieneFoto']): ?>
              <img class="ev-reporte-miniatura" src="<?= e(url('/reportes/' . $r['id'] . '/foto')) ?>" alt="" loading="lazy" width="96" height="72">
            <?php else: ?>
              <span class="ev-reporte-miniatura ev-reporte-sin-foto"><i class="fa-regular fa-image" aria-hidden="true"></i></span>
            <?php endif; ?>
            <span class="ev-min-0 flex-grow-1">
              <span class="ev-reporte-descripcion"><?= e($r['descripcion']) ?></span>
              <span class="ev-reporte-meta">
                <span><i class="<?= e(texto('icono_tipo_reporte', $r['tipo'] ?? 'desperdicio')) ?>" aria-hidden="true"></i> <?= e(texto('tipo_reporte', $r['tipo'] ?? 'desperdicio')) ?></span>
                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($r['area']['nombre']) ?></span>
                <span><i class="fa-regular fa-user" aria-hidden="true"></i> <?= e($r['reportadoPor']['nombre']) ?></span>
                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= e(fecha_local($r['capturadoEn'], true)) ?></span>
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
    <?= parcial('paginacion', [
        'pagina' => (int) $resultado['pagina'], 'totalPaginas' => (int) $resultado['totalPaginas'], 'total' => (int) $resultado['total'],
        'porPagina' => (int) $resultado['porPagina'], 'ruta' => '/reportes', 'consulta' => $filtros,
    ]) ?>
  </div>
</div>
