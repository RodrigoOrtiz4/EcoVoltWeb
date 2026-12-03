<?php
/**
 * Detalle de un reporte con su foto, su historial y el cambio de estatus (RF-023).
 * Solo se ofrecen los cambios válidos: recibido -> en atención -> resuelto,
 * y descartado desde recibido o en atención. Resuelto y descartado no se reabren.
 *
 * @var array $reporte  @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
$r = $reporte;
$acciones = [
    'en_atencion' => ['Pasar a "En atención"', 'btn-ev-primary', 'fa-screwdriver-wrench'],
    'resuelto'    => ['Marcar como resuelto', 'btn-ev-primary', 'fa-circle-check'],
    'descartado'  => ['Descartar reporte', 'btn-ev-secondary', 'fa-ban'],
];
$insignia = static fn (string $estatus): string => parcial('insignia', [
    'texto' => texto('estatus_reporte', $estatus), 'tono' => texto('insignia_estatus_reporte', $estatus), 'icono' => texto('icono_estatus_reporte', $estatus),
]);
?>
<div class="ev-columna-unica">
<a class="ev-volver mb-3" href="<?= e(url('/reportes')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a los reportes</a>

<header class="ev-encabezado-pagina">
  <div>
    <h1 class="page-titulo d-flex align-items-center flex-wrap gap-2">Reporte #<?= (int) $r['id'] ?> <?= $insignia($r['estatus']) ?></h1>
    <p class="page-subtitulo"><?= e($r['area']['nombre']) ?> · Enviado el <?= e(fecha_local($r['capturadoEn'], true)) ?></p>
  </div>
</header>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="d-grid gap-4">
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-reporte">
    <h2 class="visually-hidden" id="titulo-reporte">Datos del reporte</h2>
    <?php if ($r['tieneFoto']): ?>
      <img class="ev-reporte-foto" src="<?= e(url('/reportes/' . $r['id'] . '/foto')) ?>" alt="Foto que acompaña el reporte en <?= e($r['area']['nombre']) ?>">
    <?php endif; ?>
    <p class="ev-reporte-texto"><?= e($r['descripcion']) ?></p>
    <dl class="ev-perfil-datos">
      <div><dt>Tipo</dt><dd><?= e(texto('tipo_reporte', $r['tipo'] ?? 'desperdicio')) ?></dd></div>
      <div><dt>Área</dt><dd><?= e($r['area']['nombre']) ?></dd></div>
      <div><dt>Reportado por</dt><dd><?= e($r['reportadoPor']['nombre']) ?> <span class="fw-normal ev-texto-gris">(<?= e($r['reportadoPor']['rolEtiqueta']) ?>)</span></dd></div>
      <div><dt>Lo atiende</dt><dd><?= e($r['atiende']['nombre'] ?? 'Nadie todavía') ?></dd></div>
    </dl>
  </section>

  <?php if ($r['siguientes'] !== []): ?>
  <section class="ev-card" data-aos="fade-up" data-aos-delay="60" aria-labelledby="titulo-estatus">
    <div class="ev-card-encabezado"><div>
      <h2 class="chart-titulo" id="titulo-estatus">Cambiar estatus</h2>
      <p class="page-subtitulo">Quien lo reportó verá el cambio en su app. Un reporte resuelto o descartado ya no se reabre.</p>
    </div></div>
    <form method="post" action="<?= e(url('/reportes/' . $r['id'] . '/estatus')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="ev-field">
        <label class="ev-field-label" for="comentario">Comentario <span class="text-lowercase fw-normal">(opcional)</span></label>
        <textarea id="comentario" name="comentario" class="form-control<?= isset($errores['comentario']) ? ' is-invalid' : '' ?>" rows="2" maxlength="255"
                  placeholder="Ej. Se cambió el apagador / Era un reporte repetido." aria-describedby="nota-comentario"><?= e($viejo['comentario'] ?? '') ?></textarea>
        <div class="ev-field-note<?= isset($errores['comentario']) ? ' is-error' : '' ?>" id="nota-comentario" aria-live="polite"><?= isset($errores['comentario']) ? '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> ' . e($errores['comentario']) : '' ?></div>
      </div>
      <div class="d-flex flex-wrap gap-2 justify-content-end ev-botones-estatus">
        <?php foreach (array_reverse($r['siguientes']) as $siguiente): [$texto, $clase, $icono] = $acciones[$siguiente]; ?>
          <button type="submit" name="estatus" value="<?= e($siguiente) ?>" class="btn <?= e($clase) ?>" data-ev-cargando="Guardando…">
            <i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i> <?= e($texto) ?></button>
        <?php endforeach; ?>
      </div>
    </form>
  </section>
  <?php endif; ?>

  <section class="ev-card" data-aos="fade-up" data-aos-delay="120" aria-labelledby="titulo-historial">
    <h2 class="chart-titulo mb-3" id="titulo-historial">Historial</h2>
    <ol class="ev-historial">
      <?php foreach (array_reverse($r['historial']) as $h): ?>
        <li class="ev-historial-paso ev-historial-<?= e(texto('insignia_estatus_reporte', $h['estatus'])) ?>">
          <span class="ev-historial-punto"><i class="fa-solid <?= e(texto('icono_estatus_reporte', $h['estatus'])) ?>" aria-hidden="true"></i></span>
          <div class="ev-min-0">
            <p class="mb-0"><strong><?= e(texto('estatus_reporte', $h['estatus'])) ?></strong>
              <span class="ev-texto-gris">· <?= e($h['usuario']['nombre']) ?> (<?= e($h['usuario']['rolEtiqueta']) ?>)</span></p>
            <p class="ev-persona-sub mb-0"><?= e(fecha_local($h['fecha'], true)) ?></p>
            <?php if ($h['comentario']): ?><p class="ev-historial-comentario"><?= e($h['comentario']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
</div>
