<?php
/**
 * @var array $usuario @var list<array> $accesos @var array $resumen
 * @var ?array $alerta @var array $flash
 */
$hora = (int) (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => $saludo . ', ' . ($usuario['nombre'] ?? ''),
    'subtitulo' => ($usuario['rolEtiqueta'] ?? '') . ' · ' . ($usuario['institucion']['nombre'] ?? ''),
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<?php if ($resumen !== []): ?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <?= parcial('statcard', ['icono' => 'fa-users', 'tono' => 'success', 'valor' => $resumen['usuariosActivos'] === null ? '—' : (string) $resumen['usuariosActivos'],
        'etiqueta' => 'Cuentas activas', 'retraso' => 0]) ?>
  </div>
  <div class="col-sm-6 col-xl-3">
    <a class="text-decoration-none" href="<?= e(url('/usuarios/solicitudes')) ?>">
      <?= parcial('statcard', ['icono' => 'fa-user-clock', 'tono' => $resumen['solicitudes'] > 0 ? 'amber' : 'gray', 'valor' => (string) $resumen['solicitudes'],
          'etiqueta' => $resumen['solicitudes'] === 1 ? 'Solicitud por revisar' : 'Solicitudes por revisar', 'retraso' => 75]) ?>
    </a>
  </div>
</div>
<?php endif; ?>

<h2 class="chart-titulo mb-3">Tus secciones</h2>
<div class="row g-3">
  <?php foreach ($accesos as $i => $item): ?>
    <div class="col-sm-6 col-xl-4">
      <a class="ev-card ev-acceso" href="<?= e(url($item['ruta'])) ?>" data-aos="fade-up" data-aos-delay="<?= min(300, $i * 60) ?>">
        <span class="ev-statcard-icono ev-tono-success"><i class="fa-solid <?= e($item['icono']) ?>" aria-hidden="true"></i></span>
        <span class="ev-min-0">
          <span class="chart-titulo d-block"><?= e($item['texto']) ?></span>
          <span class="page-subtitulo d-block"><?= e($item['descripcion'] ?? $item['seccion'] ?? '') ?></span>
        </span>
      </a>
    </div>
  <?php endforeach; ?>
</div>
