<?php
/**
 * Un reto del Docente: datos, fecha límite, envíos y publicación en grupos.
 * En borrador todo se edita; publicado, solo cambian sus grupos y su fecha límite.
 *
 * @var array $reto  @var list<array> $misGrupos  @var ?string $formulario
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
$r = $reto;
$borrador = $r['estado'] === 'guardado';
$asignados = array_column($r['grupos'], 'id');
$marcados = $formulario === 'publicar' ? array_map('intval', $viejo['grupos'] ?? []) : $asignados;
$err = static fn (string $f, string $campo): ?string => $formulario === $f ? ($errores[$campo] ?? null) : null;
$tipos = ['escuela' => ['En la escuela', 'fa-school', 'success'], 'hogar' => ['En casa', 'fa-house', 'info']];
[$tipoTexto, $tipoIcono, $tipoTono] = $tipos[$r['tipo']] ?? $tipos['escuela'];
$hoy = (new DateTimeImmutable('now', new DateTimeZone(\App\Support\Config::texto('ZONA_HORARIA_LOCAL', 'America/Mexico_City'))))->format('Y-m-d');
$vencido = $r['fechaLimite'] !== null && $r['fechaLimite'] < $hoy;
$acciones = $borrador
    ? '<button type="button" class="btn btn-ev-secondary" data-ev-confirmar-accion="modal-eliminar-reto" data-ev-accion="' . e(url('/retos/' . $r['id'] . '/eliminar'))
      . '" data-ev-titulo="¿Eliminar el reto «' . e($r['titulo']) . '»?" data-ev-mensaje="No se puede deshacer." data-ev-boton="Sí, eliminar">'
      . '<i class="fa-solid fa-trash" aria-hidden="true"></i> Eliminar reto</button>'
    : '';
?>
<a class="ev-volver" href="<?= e(url('/retos')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a los retos</a>

<header class="ev-encabezado-pagina">
  <div>
    <h1 class="page-titulo d-flex align-items-center flex-wrap gap-2"><?= e($r['titulo']) ?>
      <?= parcial('insignia', $borrador ? ['texto' => 'Borrador', 'tono' => 'gray', 'icono' => 'fa-pen'] : ['texto' => 'Publicado', 'tono' => 'success', 'icono' => 'fa-circle-check']) ?></h1>
    <p class="page-subtitulo"><?= $borrador ? 'Mientras esté en borrador puedes cambiar todo. Al publicarlo llega a la app de tus alumnos.' : 'Publicado en: ' . e($r['gruposNombres'] ?? '—') . '. Su contenido ya no se edita.' ?></p>
  </div>
  <?php if ($acciones !== ''): ?><div class="ev-acciones"><?= $acciones ?></div><?php endif; ?>
</header>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<div class="d-grid gap-4">
  <!-- Datos -->
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-datos">
    <h2 class="chart-titulo mb-3" id="titulo-datos">Datos del reto</h2>
    <?php if ($borrador): ?>
      <form method="post" action="<?= e(url('/retos/' . $r['id'] . '/datos')) ?>" novalidate data-ev-formulario>
        <?= campo_csrf() ?>
        <?= parcial('reto_campos', ['valores' => $formulario === 'datos' ? $viejo : $r, 'errores' => $formulario === 'datos' ? $errores : [], 'prefijo' => 'datos']) ?>
        <div class="ev-card-pie"><button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button></div>
      </form>
    <?php else: ?>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?= parcial('insignia', ['texto' => $tipoTexto, 'tono' => $tipoTono, 'icono' => $tipoIcono]) ?>
        <?= parcial('insignia', ['texto' => $r['puntos'] . ' puntos', 'tono' => 'amber', 'icono' => 'fa-star']) ?>
      </div>
      <p class="mb-3"><?= nl2br(e($r['descripcion'])) ?></p>
      <form class="ev-reto-fecha" method="post" action="<?= e(url('/retos/' . $r['id'] . '/fecha-limite')) ?>" novalidate data-ev-formulario>
        <?= campo_csrf() ?>
        <div class="ev-field mb-0">
          <label class="ev-field-label" for="fecha-limite">Fecha límite <span class="text-lowercase fw-normal">(opcional)</span></label>
          <input type="date" class="form-control ev-campo-fecha<?= $err('fecha', 'fechaLimite') ? ' is-invalid' : '' ?>" id="fecha-limite" name="fechaLimite"
                 value="<?= e((string) ($formulario === 'fecha' ? ($viejo['fechaLimite'] ?? '') : ($r['fechaLimite'] ?? ''))) ?>">
        </div>
        <button type="submit" class="btn btn-ev-secondary" data-ev-cargando="Guardando…"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Guardar fecha</button>
        <div class="ev-field-note ev-reto-fecha-nota<?= $err('fecha', 'fechaLimite') ? ' is-error' : '' ?>"><?= $err('fecha', 'fechaLimite') ? e($err('fecha', 'fechaLimite'))
            : ($vencido ? '<span class="ev-texto-alerta"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Ya pasó: tus alumnos no pueden enviarlo. Amplíala si quieres darles más tiempo.</span>'
            : 'Es el último día para enviarlo. Déjala vacía si no tiene límite.') ?></div>
      </form>
    <?php endif; ?>
  </section>

  <?php if (!$borrador): ?>
  <!-- Envíos -->
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-envios">
    <div class="ev-tabla-cabecera p-0 mb-3 border-0">
      <div><h2 class="chart-titulo mb-0" id="titulo-envios">Envíos de tus alumnos</h2>
        <p class="page-subtitulo mb-0">Al validar un envío se le dan los <?= (int) $r['puntos'] ?> puntos al alumno.</p></div>
      <a class="btn btn-ev-primary" href="<?= e(url('/retos/validar?reto=' . $r['id'])) ?>"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Revisar envíos</a>
    </div>
    <div class="ev-reto-cuentas">
      <?php foreach ([['por_validar', 'Por validar', 'amber', 'fa-hourglass-half', $r['porValidar']], ['validado', 'Validados', 'success', 'fa-circle-check', $r['validados']],
          ['rechazado', 'Rechazados', 'danger', 'fa-circle-xmark', $r['rechazados']]] as [$estado, $texto, $tono, $icono, $n]): ?>
        <a class="ev-reto-cuenta" href="<?= e(url('/retos/validar?estado=' . $estado . '&reto=' . $r['id'])) ?>">
          <span class="ev-aviso-icono ev-tono-<?= $tono ?>"><i class="fa-solid <?= $icono ?>" aria-hidden="true"></i></span>
          <span><strong><?= (int) $n ?></strong> <?= $texto ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Publicación -->
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-publicar">
    <h2 class="chart-titulo" id="titulo-publicar"><?= $borrador ? 'Publicar en tus grupos' : 'Grupos que lo ven' ?></h2>
    <p class="page-subtitulo mb-3"><?= $borrador ? 'Elige los grupos; sus alumnos lo verán en la app y recibirán un aviso.' : 'Puedes agregarlo a más grupos o quitarlo de alguno.' ?></p>
    <?php if ($misGrupos === []): ?>
      <p class="mb-0 ev-texto-gris">No tienes grupos activos. <a href="<?= e(url('/grupos')) ?>">Crea uno</a> para poder publicar.</p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/retos/' . $r['id'] . '/publicar')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <fieldset>
        <legend class="visually-hidden">Grupos</legend>
        <div class="ev-chips">
          <?php foreach ($misGrupos as $g): ?>
            <input type="checkbox" class="btn-check" name="grupos[]" id="grupo-<?= (int) $g['id'] ?>" value="<?= (int) $g['id'] ?>"<?= in_array($g['id'], $marcados, true) ? ' checked' : '' ?>>
            <label class="ev-chip" for="grupo-<?= (int) $g['id'] ?>"><i class="fa-solid fa-check" aria-hidden="true"></i><?= e($g['nombre']) ?></label>
          <?php endforeach; ?>
        </div>
        <?php foreach (['grupos', 'fechaLimite'] as $campo): if ($err('publicar', $campo)): ?>
          <div class="ev-field-note is-error mt-2"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($err('publicar', $campo)) ?></div>
        <?php endif; endforeach; ?>
      </fieldset>
      <div class="ev-card-pie">
        <?php if (!$borrador && !$r['tieneEnvios']): ?>
          <button type="submit" class="btn btn-ev-secondary me-auto" formaction="<?= e(url('/retos/' . $r['id'] . '/borrador')) ?>"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Volver a borrador</button>
        <?php endif; ?>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Publicando…">
          <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?= $borrador ? 'Publicar reto' : 'Guardar grupos' ?></button>
      </div>
    </form>
    <?php endif; ?>
  </section>
</div>

<?= parcial('modal_confirmar', ['id' => 'modal-eliminar-reto', 'variante' => 'danger', 'icono' => 'fa-trash', 'iconoBoton' => 'fa-trash', 'boton' => 'Sí, eliminar']) ?>
