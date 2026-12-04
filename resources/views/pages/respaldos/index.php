<?php
/**
 * Respaldos de la institución (Administrativo): se generan solos cada noche a las 12:00 a. m.
 * Aquí solo se ven y se restauran; restaurar pide escribir el nombre de la institución.
 *
 * @var ?array $respaldos  respuesta de GET /respaldos  @var array $errores  @var array $viejo
 * @var ?array $alerta  @var array $flash  @var ?string $modal  @var ?string $elegido  id del respaldo del modal
 */
$lista = $respaldos['respaldos'] ?? [];
$eventos = $respaldos['eventos'] ?? [];
$institucion = (string) ($respaldos['institucion'] ?? '');
$diarios = (int) ($respaldos['conservados']['diarios'] ?? 7);
$ultimo = null;
foreach ($lista as $r) {
    if ($r['tipo'] === 'diario') {
        $ultimo = $r;
        break;
    }
}
$otros = array_values(array_filter($lista, static fn (array $r): bool => $r !== $ultimo));

$tamano = static fn (int $kb): string => $kb >= 1024 ? numero($kb / 1024, 1) . ' MB' : numero($kb) . ' KB';
// Fecha de un respaldo a partir de su id (diario_AAAAMMDD-HHMMSS, en UTC)
$fechaDeId = static function (?string $id): ?string {
    return $id !== null && preg_match('/_(\d{4})(\d{2})(\d{2})-(\d{2})(\d{2})(\d{2})$/', $id, $m)
        ? "{$m[1]}-{$m[2]}-{$m[3]}T{$m[4]}:{$m[5]}:{$m[6]}Z" : null;
};
$botonRestaurar = static function (array $r, string $clase) use ($institucion): string {
    return '<button type="button" class="btn ' . $clase . '" data-ev-modal-formulario="modal-restaurar" data-ev-accion="' . e(url('/respaldos/restaurar')) . '"'
        . ' data-respaldo="' . e($r['id']) . '" data-fecha="' . e(fecha_larga($r['generadoEn'], true)) . '">'
        . '<i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Restaurar</button>';
};

// Aviso si el último respaldo automático falló (y no hubo uno bueno después)
$fallaReciente = null;
foreach ($eventos as $ev) {
    if ($ev['evento'] === 'generado') {
        break;
    }
    if ($ev['evento'] === 'error_generar') {
        $fallaReciente = $ev;
        break;
    }
}

$estilos = [
    'generado'        => ['fa-circle-check', 'success', 'Respaldo automático generado'],
    'restaurado'      => ['fa-clock-rotate-left', 'info', 'Se restauró un respaldo'],
    'error_generar'   => ['fa-triangle-exclamation', 'danger', 'Falló el respaldo automático'],
    'error_restaurar' => ['fa-circle-xmark', 'danger', 'No se pudo restaurar'],
];
$fechaElegido = '';
foreach ($lista as $r) {
    if ($r['id'] === ($elegido ?? null)) {
        $fechaElegido = fecha_larga($r['generadoEn'], true);
    }
}
?>
<div class="ev-columna-unica">
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Respaldos',
    'subtitulo' => 'Cada noche a las 12:00 a. m. se guarda una copia de los datos de tu institución. Se conservan las últimas ' . $diarios . '.',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?>

<?php if ($fallaReciente !== null): ?>
<div class="ev-alert ev-alert-danger" role="alert">
  <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
  <p>El respaldo automático del <?= e(fecha_larga($fallaReciente['fecha'], true)) ?> falló: <?= e((string) $fallaReciente['detalle']) ?>
    Los respaldos anteriores siguen disponibles; esta noche se intentará de nuevo.</p>
</div>
<?php endif; ?>

<?php if ($respaldos !== null): ?>
<div class="d-grid gap-4">
  <section class="ev-card" data-aos="fade-up">
    <?php if ($ultimo === null && $otros === []): ?>
      <?= parcial('estado_vacio', ['icono' => 'fa-clock-rotate-left', 'titulo' => 'Aún no hay respaldos',
          'mensaje' => 'El primero se generará esta noche a las 12:00 a. m. No tienes que hacer nada.']) ?>
    <?php elseif ($ultimo !== null): ?>
      <div class="ev-respaldo-principal">
        <span class="ev-statcard-icono ev-tono-success"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
        <div class="flex-grow-1 ev-min-0">
          <p class="ev-respaldo-etiqueta">Último respaldo</p>
          <p class="ev-respaldo-fecha"><?= e(fecha_larga($ultimo['generadoEn'], true)) ?></p>
          <p class="page-subtitulo mb-0">Si lo restauras, todo lo registrado después de esa fecha se eliminará.</p>
        </div>
        <?= $botonRestaurar($ultimo, 'btn-ev-danger') ?>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($otros !== []): ?>
  <section class="ev-card" data-aos="fade-up" data-aos-delay="60">
    <div class="ev-card-encabezado">
      <div><h2 class="chart-titulo">Otros respaldos</h2>
        <p class="page-subtitulo">«Antes de restaurar» es la copia que se guarda sola justo antes de cada restauración: sirve para deshacerla.</p></div>
    </div>
    <ul class="ev-respaldos">
      <?php foreach ($otros as $r): ?>
        <li class="ev-respaldo">
          <div class="flex-grow-1 ev-min-0">
            <p class="ev-respaldo-nombre"><?= e(fecha_larga($r['generadoEn'], true)) ?></p>
            <p class="ev-field-ayuda mb-0">
              <?php if ($r['tipo'] === 'previo'): ?><span class="ev-badge ev-badge-info">Antes de restaurar</span><?php else: ?><span class="ev-badge ev-badge-gray">Automático</span><?php endif; ?>
              <?= e($tamano((int) $r['tamanoKb'])) ?>
            </p>
          </div>
          <?= $botonRestaurar($r, 'btn-ev-secondary') ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($eventos !== []): ?>
  <section class="ev-card" data-aos="fade-up" data-aos-delay="120">
    <div class="ev-card-encabezado"><h2 class="chart-titulo">Historial</h2></div>
    <ul class="ev-respaldos">
      <?php foreach ($eventos as $ev): [$icono, $tono, $texto] = $estilos[$ev['evento']] ?? ['fa-circle-info', 'gray', $ev['evento']]; ?>
        <li class="ev-respaldo">
          <span class="ev-aviso-icono ev-tono-<?= e($tono) ?>"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
          <div class="flex-grow-1 ev-min-0">
            <p class="ev-respaldo-nombre"><?= e($texto) ?></p>
            <p class="ev-field-ayuda mb-0">
              <?= e(fecha_local($ev['fecha'], true)) ?>
              <?php if ($ev['evento'] === 'restaurado' || $ev['evento'] === 'error_restaurar'): ?>
                · respaldo del <?= e(fecha_local($fechaDeId($ev['respaldo']), true)) ?><?= !empty($ev['usuario']) ? ' · ' . e($ev['usuario']) : '' ?>
              <?php endif; ?>
              <?php if ($ev['evento'] !== 'restaurado' && !empty($ev['detalle'])): ?>· <?= e($ev['detalle']) ?><?php endif; ?>
            </p>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>
<?php endif; ?>
</div>

<div class="modal fade" id="modal-restaurar" tabindex="-1" aria-labelledby="modal-restaurar-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e(url('/respaldos/restaurar')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <input type="hidden" name="respaldo" value="<?= e($elegido ?? '') ?>" data-ev-rellenar="respaldo">
      <div class="modal-header">
        <h2 class="modal-title" id="modal-restaurar-titulo">Restaurar respaldo</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <div class="ev-alert ev-alert-danger">
          <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
          <p>Los datos volverán a como estaban el <strong data-ev-rellenar="fecha"><?= e($fechaElegido) ?></strong>.
            Todo lo registrado después (lecturas, reportes, cuentas, avances…) <strong>se eliminará de forma permanente</strong>
            y todas las sesiones de tu institución se cerrarán.</p>
        </div>
        <p class="ev-field-ayuda">Antes se guarda una copia del estado actual por si necesitas deshacerlo.</p>
        <?= parcial('campo', ['nombre' => 'confirmacion', 'id' => 'restaurar-confirmacion', 'etiqueta' => 'Escribe el nombre de tu institución para confirmar',
            'icono' => 'fa-school', 'valor' => $viejo['confirmacion'] ?? '', 'error' => $errores['confirmacion'] ?? null, 'maxlength' => 160,
            'requerido' => true, 'mensajeRequerido' => 'Escribe el nombre de tu institución.',
            'autocomplete' => 'off', 'ayuda' => 'Tal como aparece: ' . $institucion,
            'atributos' => 'data-ev-nombre-esperado="' . e($institucion) . '"']) ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-danger" data-ev-cargando="Restaurando…" data-ev-restaurar disabled><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Restaurar</button>
      </div>
    </form>
  </div>
</div>
