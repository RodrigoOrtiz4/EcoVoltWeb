<?php
/**
 * Umbrales que disparan las alertas de consumo (Administrativo).
 *
 * @var ?array $umbrales  @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
$valor = static fn (string $campo): string => (string) ($viejo[$campo] ?? (isset($umbrales[$campo]) ? (is_float($umbrales[$campo]) ? rtrim(rtrim(number_format($umbrales[$campo], 2, '.', ''), '0'), '.') : $umbrales[$campo]) : ''));
?>
<div class="ev-columna-unica">
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Umbrales de alerta',
    'subtitulo' => 'Cuándo se avisa de un consumo fuera de lo normal. Los cambios aplican a las lecturas que se registren desde ahora.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($umbrales !== null): ?>
<form method="post" action="<?= e(url('/umbrales')) ?>" novalidate data-ev-formulario class="d-grid gap-4">
  <?= campo_csrf() ?>

  <section class="ev-card" data-aos="fade-up">
    <div class="ev-card-encabezado">
      <span class="ev-statcard-icono ev-tono-amber"><i class="fa-solid fa-ghost" aria-hidden="true"></i></span>
      <div class="flex-grow-1"><h2 class="chart-titulo">Consumo fantasma</h2>
        <p class="page-subtitulo">Los fines de semana la escuela está vacía. Si entre el cierre de clases y el inicio de la semana siguiente se consume más de esta cantidad, se genera una alerta.</p></div>
    </div>
    <div class="row g-3">
      <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'fantasmaKwh', 'id' => 'umbral-fantasma', 'etiqueta' => 'kWh permitidos el fin de semana', 'icono' => 'fa-bolt',
          'valor' => $valor('fantasmaKwh'), 'error' => $errores['fantasmaKwh'] ?? null, 'requerido' => true, 'mensajeRequerido' => 'Escribe los kWh permitidos.',
          'atributos' => 'inputmode="decimal"', 'maxlength' => 9]) ?></div>
    </div>
  </section>

  <section class="ev-card" data-aos="fade-up" data-aos-delay="60">
    <div class="ev-card-encabezado">
      <span class="ev-statcard-icono ev-tono-danger"><i class="fa-solid fa-fire" aria-hidden="true"></i></span>
      <div class="flex-grow-1"><h2 class="chart-titulo">Consumo excesivo</h2>
        <p class="page-subtitulo">Compara el consumo de cada semana de clases (del inicio al cierre) con el promedio de las semanas anteriores.</p></div>
    </div>
    <div class="row g-3">
      <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'excesivoPct', 'id' => 'umbral-excesivo', 'etiqueta' => '% por encima del promedio', 'icono' => 'fa-percent',
          'valor' => $valor('excesivoPct'), 'error' => $errores['excesivoPct'] ?? null, 'requerido' => true, 'mensajeRequerido' => 'Escribe el porcentaje.',
          'atributos' => 'inputmode="decimal"', 'maxlength' => 6, 'ayuda' => 'Ej. 30: alerta si la semana consume 30 % más que el promedio.']) ?></div>
      <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'semanasComparacion', 'id' => 'umbral-comparacion', 'etiqueta' => 'Semanas para el promedio', 'icono' => 'fa-calendar-week',
          'valor' => $valor('semanasComparacion'), 'error' => $errores['semanasComparacion'] ?? null, 'requerido' => true, 'mensajeRequerido' => 'Escribe las semanas.',
          'atributos' => 'inputmode="numeric"', 'maxlength' => 2, 'ayuda' => '0 usa todo el historial; 8 usa solo las últimas 8 semanas.']) ?></div>
      <div class="col-sm-6"><?= parcial('campo', ['nombre' => 'semanasMinimas', 'id' => 'umbral-minimas', 'etiqueta' => 'Semanas mínimas de historial', 'icono' => 'fa-hourglass-half',
          'valor' => $valor('semanasMinimas'), 'error' => $errores['semanasMinimas'] ?? null, 'requerido' => true, 'mensajeRequerido' => 'Escribe las semanas mínimas.',
          'atributos' => 'inputmode="numeric"', 'maxlength' => 2, 'ayuda' => 'Antes de tener estas semanas registradas no se evalúa el consumo excesivo.']) ?></div>
    </div>
  </section>

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <p class="ev-field-ayuda mb-0">
      <?php if (!empty($umbrales['actualizadoPor'])): ?>
        <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Último cambio: <?= e($umbrales['actualizadoPor']) ?>, <?= e(fecha_local($umbrales['actualizadoEn'], true)) ?>.
      <?php else: ?>
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Son los valores iniciales; ajústalos con el director y el asesor técnico.
      <?php endif; ?>
    </p>
    <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar umbrales</button>
  </div>
</form>
<?php endif; ?>
</div>
