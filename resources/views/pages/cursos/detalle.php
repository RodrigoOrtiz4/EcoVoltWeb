<?php
/**
 * Un curso del Docente: datos, pasos del curso (evaluación inicial, lecciones en orden y
 * evaluación final con las mismas preguntas), avance de los alumnos y publicación en grupos.
 * En borrador todo se edita; publicado, solo cambian sus grupos y se ve el avance.
 *
 * @var array $curso  @var list<array> $misGrupos  @var ?string $formulario
 * @var ?array $avanceCurso  avance de los alumnos del grupo elegido (solo publicado)
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash
 */
$c = $curso;
$borrador = $c['estado'] === 'guardado';
$asignados = array_column($c['grupos'], 'id');
$marcados = $formulario === 'publicar' ? array_map('intval', $viejo['grupos'] ?? []) : $asignados;
$err = static fn (string $f, string $campo): ?string => $formulario === $f ? ($errores[$campo] ?? null) : null;
$enModal = !empty($modal) && $modal === 'modal-leccion';
$preguntas = (int) $c['evaluacion']['preguntas'];
$faltanPreguntas = $preguntas < (int) $c['evaluacion']['minimas'];
$textoPreguntas = $preguntas === 1 ? '1 pregunta' : $preguntas . ' preguntas';
$acciones = $borrador
    ? '<button type="button" class="btn btn-ev-secondary" data-ev-confirmar-accion="modal-eliminar-curso" data-ev-accion="' . e(url('/cursos/' . $c['id'] . '/eliminar'))
      . '" data-ev-titulo="¿Eliminar el curso «' . e($c['titulo']) . '»?" data-ev-mensaje="Se borran su evaluación y sus lecciones. No se puede deshacer." data-ev-boton="Sí, eliminar">'
      . '<i class="fa-solid fa-trash" aria-hidden="true"></i> Eliminar curso</button>'
    : '';
$porcentaje = static fn (?float $v): string => $v === null ? '<span class="ev-texto-gris">—</span>' : numero($v, 1);
?>
<a class="ev-volver" href="<?= e(url('/cursos')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a los cursos</a>

<header class="ev-encabezado-pagina">
  <div>
    <h1 class="page-titulo d-flex align-items-center flex-wrap gap-2"><?= e($c['titulo']) ?>
      <?= parcial('insignia', $borrador ? ['texto' => 'Borrador', 'tono' => 'gray', 'icono' => 'fa-pen'] : ['texto' => 'Publicado', 'tono' => 'success', 'icono' => 'fa-circle-check']) ?></h1>
    <p class="page-subtitulo"><?= $borrador ? 'Mientras esté en borrador puedes cambiar todo. Al publicarlo llega a la app de tus alumnos.' : 'Publicado en: ' . e($c['gruposNombres'] ?? '—') . '. Su contenido ya no se edita.' ?></p>
  </div>
  <?php if ($acciones !== ''): ?><div class="ev-acciones"><?= $acciones ?></div><?php endif; ?>
</header>

<div id="ev-avisos-curso"><?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?></div>

<div class="d-grid gap-4">
  <!-- Datos -->
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-datos">
    <h2 class="chart-titulo mb-3" id="titulo-datos">Datos del curso</h2>
    <?php if ($borrador): ?>
      <form method="post" action="<?= e(url('/cursos/' . $c['id'] . '/datos')) ?>" novalidate data-ev-formulario>
        <?= campo_csrf() ?>
        <?= parcial('campo', ['nombre' => 'titulo', 'id' => 'datos-titulo', 'etiqueta' => 'Título', 'icono' => 'fa-book-open', 'maxlength' => 100, 'requerido' => true,
            'valor' => $formulario === 'datos' ? ($viejo['titulo'] ?? '') : $c['titulo'], 'error' => $err('datos', 'titulo'), 'mensajeRequerido' => 'Escribe el título del curso.']) ?>
        <div class="ev-field">
          <label class="ev-field-label" for="datos-descripcion">Descripción <span class="text-lowercase fw-normal">(opcional)</span></label>
          <textarea id="datos-descripcion" name="descripcion" class="form-control<?= $err('datos', 'descripcion') ? ' is-invalid' : '' ?>" rows="3" maxlength="1000"><?= e($formulario === 'datos' ? ($viejo['descripcion'] ?? '') : ($c['descripcion'] ?? '')) ?></textarea>
          <div class="ev-field-note<?= $err('datos', 'descripcion') ? ' is-error' : '' ?>"><?= e((string) $err('datos', 'descripcion')) ?></div>
        </div>
        <div class="ev-card-pie"><button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button></div>
      </form>
    <?php else: ?>
      <p class="mb-0"><?= $c['descripcion'] ? nl2br(e($c['descripcion'])) : '<span class="ev-texto-gris">Sin descripción.</span>' ?></p>
    <?php endif; ?>
  </section>

  <!-- Pasos del curso: evaluación inicial -> lecciones -> evaluación final -->
  <section class="ev-card ev-card-sin-relleno" id="sesiones" data-aos="fade-up" aria-labelledby="titulo-sesiones">
    <div class="ev-tabla-cabecera">
      <div><h2 class="chart-titulo mb-0" id="titulo-sesiones">Pasos del curso</h2>
        <p class="page-subtitulo mb-0">Tus alumnos los recorren en este orden y cada paso se abre al terminar el anterior. Al terminar el curso ganan <strong><?= (int) $c['puntos'] ?> puntos</strong>.</p></div>
      <?php if ($borrador): ?>
        <button type="button" class="btn btn-ev-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-leccion"><i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar lección</button>
      <?php endif; ?>
    </div>

    <a class="ev-paso-curso" href="<?= e(url('/cursos/' . $c['id'] . '/evaluacion')) ?>">
      <span class="ev-paso-icono ev-tono-info"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
      <span class="ev-min-0 flex-grow-1">
        <span class="ev-persona-nombre d-block">Evaluación inicial</span>
        <span class="ev-reporte-meta">
          <span class="<?= $faltanPreguntas ? 'ev-texto-alerta' : '' ?>"><i class="fa-solid <?= $faltanPreguntas ? 'fa-triangle-exclamation' : 'fa-clipboard-question' ?>" aria-hidden="true"></i>
            <?= $preguntas === 0 ? 'Sin preguntas' : $textoPreguntas ?><?= $faltanPreguntas ? ' (mínimo ' . (int) $c['evaluacion']['minimas'] . ')' : '' ?></span>
          <span>Al empezar: mide lo que ya saben</span>
        </span>
      </span>
      <span class="ev-paso-accion"><?= $borrador ? 'Editar preguntas' : 'Ver preguntas' ?> <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
    </a>

    <div id="ev-sesiones-lista">
    <?php if ($c['sesiones'] === []): ?>
      <?= parcial('estado_vacio', ['icono' => 'fa-book-open-reader', 'titulo' => 'Este curso aún no tiene lecciones', 'mensaje' => 'Agrega la primera con el botón "Agregar lección".']) ?>
    <?php else: ?>
    <ol class="ev-lista-sesiones">
      <?php foreach ($c['sesiones'] as $i => $s): ?>
        <li data-ev-sesion="<?= (int) $s['id'] ?>">
          <span class="ev-sesion-numero"><?= (int) $s['numero'] ?></span>
          <a class="ev-min-0 flex-grow-1 ev-sesion-enlace" href="<?= e(url('/cursos/' . $c['id'] . '/lecciones/' . $s['id'])) ?>">
            <span class="ev-persona-nombre d-block"><?= e($s['titulo']) ?></span>
            <?php if ($s['resumen']): ?><span class="ev-persona-sub d-block"><?= e($s['resumen']) ?></span><?php endif; ?>
            <span class="ev-reporte-meta">
              <?php if ($s['bloques'] === 0): ?>
                <span class="ev-texto-alerta"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Sin contenido</span>
              <?php else: ?>
                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= (int) $s['minutos'] ?> min de lectura</span>
                <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> <?= (int) $s['bloques'] ?> <?= $s['bloques'] === 1 ? 'bloque' : 'bloques' ?></span>
              <?php endif; ?>
              <?php if ($s['tieneRepaso']): ?><span><i class="fa-solid fa-circle-question" aria-hidden="true"></i> Pregunta rápida</span><?php endif; ?>
            </span>
          </a>
          <?php if ($borrador): ?>
          <span class="ev-sesion-orden">
            <?php foreach (['arriba' => ['fa-arrow-up', 'Subir', $i === 0], 'abajo' => ['fa-arrow-down', 'Bajar', $i === count($c['sesiones']) - 1]] as $dir => [$icono, $texto, $deshabilitado]): ?>
              <form method="post" action="<?= e(url('/cursos/' . $c['id'] . '/lecciones/' . $s['id'] . '/mover')) ?>" data-ev-mover="<?= $dir ?>">
                <?= campo_csrf() ?><input type="hidden" name="direccion" value="<?= $dir ?>">
                <button type="submit" class="btn btn-ev-secondary btn-sm btn-icono" aria-label="<?= $texto ?> la lección <?= (int) $s['numero'] ?>" title="<?= $texto ?>"<?= $deshabilitado ? ' disabled' : '' ?>>
                  <i class="fa-solid <?= $icono ?>" aria-hidden="true"></i></button>
              </form>
            <?php endforeach; ?>
          </span>
          <?php endif; ?>
          <i class="fa-solid fa-chevron-right ev-texto-gris" aria-hidden="true"></i>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
    </div>

    <a class="ev-paso-curso ev-paso-final" href="<?= e(url('/cursos/' . $c['id'] . '/evaluacion')) ?>">
      <span class="ev-paso-icono ev-tono-success"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
      <span class="ev-min-0 flex-grow-1">
        <span class="ev-persona-nombre d-block">Evaluación final</span>
        <span class="ev-reporte-meta"><span>Las mismas preguntas de la inicial, al terminar las lecciones: así ves cuánto aprendieron</span></span>
      </span>
      <span class="ev-paso-accion">Ver preguntas <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
    </a>
  </section>

  <?php if ($avanceCurso !== null): $av = $avanceCurso; $res = $av['resumen']; $totalLecciones = (int) $av['curso']['totalLecciones']; ?>
  <!-- Avance de los alumnos -->
  <section class="ev-card ev-card-sin-relleno" id="avance" data-aos="fade-up" aria-labelledby="titulo-avance">
    <div class="px-3 pt-3 mb-2">
      <h2 class="chart-titulo mb-0" id="titulo-avance">Avance de los alumnos</h2>
      <p class="page-subtitulo">Un alumno termina el curso al contestar la evaluación final. La mejora compara su calificación final con la inicial.</p>
      <?php if (count($av['grupos']) > 1): ?>
        <div class="ev-chips mb-3" role="group" aria-label="Grupo">
          <?php foreach ($av['grupos'] as $g): $activo = $g['id'] === $av['grupo']['id']; ?>
            <a class="ev-chip ev-chip-boton<?= $activo ? ' activo' : '' ?>" data-ev-grupo-avance href="<?= e(url('/cursos/' . $c['id'] . '?grupo=' . $g['id'])) ?>#avance"<?= $activo ? ' aria-current="true"' : '' ?>><?= e($g['nombre']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($res['alumnos'] > 0): ?>
        <div class="ev-avance-curso-resumen">
          <p class="mb-0"><strong><?= (int) $res['terminaron'] ?> de <?= (int) $res['alumnos'] ?></strong> alumnos de <?= e($av['grupo']['nombre']) ?> terminaron el curso.
            <?php if ($res['promedioInicial'] !== null): ?><span class="ev-persona-sub d-block">Promedio inicial <?= numero($res['promedioInicial'], 1) ?><?= $res['promedioFinal'] !== null ? ' · final ' . numero($res['promedioFinal'], 1) : '' ?></span><?php endif; ?></p>
          <div class="d-flex flex-wrap gap-2">
            <?= parcial('insignia', ['texto' => 'Terminado: ' . (int) $res['terminaron'], 'tono' => 'success', 'icono' => 'fa-circle-check']) ?>
            <?= parcial('insignia', ['texto' => 'En curso: ' . (int) $res['enCurso'], 'tono' => 'amber', 'icono' => 'fa-hourglass-half']) ?>
            <?= parcial('insignia', ['texto' => 'Sin empezar: ' . (int) $res['sinEmpezar'], 'tono' => 'gray', 'icono' => 'fa-circle-minus']) ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($av['alumnos'] === []): ?>
      <?= parcial('estado_vacio', ['icono' => 'fa-children', 'titulo' => 'Este grupo no tiene alumnos', 'mensaje' => 'Cuando se inscriban, aquí verás su avance en el curso.']) ?>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover ev-table">
        <thead><tr><th scope="col">Alumno</th><th scope="col" class="ev-col-barra">Lecciones</th><th scope="col">Estado</th>
          <th scope="col" class="text-center">Inicial</th><th scope="col" class="text-center">Final</th><th scope="col" class="text-center">Mejora</th></tr></thead>
        <tbody>
        <?php foreach ($av['alumnos'] as $a):
          $estado = ['terminado' => ['Terminado', 'success', 'fa-circle-check'], 'en_curso' => ['En curso', 'amber', 'fa-hourglass-half'], 'sin_empezar' => ['Sin empezar', 'gray', 'fa-circle-minus']][$a['estado']]; ?>
          <tr>
            <td><span class="ev-persona-nombre d-block"><?= e($a['nombre']) ?></span><span class="ev-persona-sub"><?= e($a['correo']) ?></span></td>
            <td class="ev-col-barra">
              <div class="ev-barra-porcentaje"><span style="width: <?= $totalLecciones > 0 ? min(100, round($a['lecciones'] / $totalLecciones * 100)) : 0 ?>%"></span></div>
              <span class="ev-persona-sub"><?= (int) $a['lecciones'] ?> de <?= $totalLecciones ?> lecciones</span>
            </td>
            <td><?= parcial('insignia', ['texto' => $estado[0], 'tono' => $estado[1], 'icono' => $estado[2]]) ?>
              <?php if ($a['terminadoEn']): ?><span class="ev-persona-sub d-block mt-1"><?= e(fecha_local($a['terminadoEn'])) ?></span><?php endif; ?></td>
            <td class="text-center"><?= $porcentaje($a['inicial']) ?></td>
            <td class="text-center fw-semibold"><?= $porcentaje($a['final']) ?></td>
            <td class="text-center"><?php if ($a['mejora'] === null): ?><span class="ev-texto-gris">—</span><?php else: ?>
              <span class="ev-mejora<?= $a['mejora'] > 0 ? ' sube' : ($a['mejora'] < 0 ? ' baja' : '') ?>"><?= $a['mejora'] > 0 ? '+' : '' ?><?= numero($a['mejora'], 1) ?></span><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- Publicación -->
  <section class="ev-card" data-aos="fade-up" aria-labelledby="titulo-publicar">
    <h2 class="chart-titulo" id="titulo-publicar"><?= $borrador ? 'Publicar en tus grupos' : 'Grupos que lo ven' ?></h2>
    <p class="page-subtitulo mb-3"><?= $borrador ? 'Elige los grupos; sus alumnos lo verán en la app.' : 'Puedes agregarlo a más grupos o quitarlo de alguno.' ?></p>
    <div id="ev-pendientes-curso">
    <?php if ($borrador && $c['pendientes'] !== []): ?>
      <div class="ev-alert ev-alert-amber" role="status"><i class="fa-solid fa-list-check" aria-hidden="true"></i>
        <div><p class="fw-semibold">Para publicarlo falta:</p><ul class="mb-0 ps-3"><?php foreach ($c['pendientes'] as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>
    </div>
    <?php if ($misGrupos === []): ?>
      <p class="mb-0 ev-texto-gris">No tienes grupos activos. <a href="<?= e(url('/grupos')) ?>">Crea uno</a> para poder publicar.</p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/cursos/' . $c['id'] . '/publicar')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <fieldset>
        <legend class="visually-hidden">Grupos</legend>
        <div class="ev-chips">
          <?php foreach ($misGrupos as $g): ?>
            <input type="checkbox" class="btn-check" name="grupos[]" id="grupo-<?= (int) $g['id'] ?>" value="<?= (int) $g['id'] ?>"<?= in_array($g['id'], $marcados, true) ? ' checked' : '' ?>>
            <label class="ev-chip" for="grupo-<?= (int) $g['id'] ?>"><i class="fa-solid fa-check" aria-hidden="true"></i><?= e($g['nombre']) ?></label>
          <?php endforeach; ?>
        </div>
        <?php if ($err('publicar', 'grupos')): ?><div class="ev-field-note is-error mt-2"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($err('publicar', 'grupos')) ?></div><?php endif; ?>
      </fieldset>
      <div class="ev-card-pie">
        <?php if (!$borrador && !$c['tieneAvance']): ?>
          <button type="submit" class="btn btn-ev-secondary me-auto" formaction="<?= e(url('/cursos/' . $c['id'] . '/borrador')) ?>"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Volver a borrador</button>
        <?php endif; ?>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Publicando…"<?= $borrador && $c['pendientes'] !== [] ? ' disabled' : '' ?>>
          <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?= $borrador ? 'Publicar curso' : 'Guardar grupos' ?></button>
      </div>
    </form>
    <?php endif; ?>
  </section>
</div>

<?= parcial('modal_confirmar', ['id' => 'modal-eliminar-curso', 'variante' => 'danger', 'icono' => 'fa-trash', 'iconoBoton' => 'fa-trash', 'boton' => 'Sí, eliminar']) ?>

<?php if ($borrador): $vl = $enModal ? $viejo : []; $el = $enModal ? $errores : []; ?>
<!-- Nueva lección -->
<div class="modal fade" id="modal-leccion" tabindex="-1" aria-labelledby="modal-leccion-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e(url('/cursos/' . $c['id'] . '/lecciones')) ?>" novalidate data-ev-formulario>
      <?= campo_csrf() ?>
      <div class="modal-header">
        <div><h2 class="modal-title" id="modal-leccion-titulo">Nueva lección</h2>
          <p class="form-subtitle mb-0">Después escribirás su contenido con bloques.</p></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body py-0">
        <?= parcial('campo', ['nombre' => 'titulo', 'id' => 'nueva-titulo', 'etiqueta' => 'Título', 'icono' => 'fa-heading', 'valor' => (string) ($vl['titulo'] ?? ''),
            'error' => $el['titulo'] ?? null, 'maxlength' => 100, 'requerido' => true, 'mensajeRequerido' => 'Escribe el título de la lección.',
            'placeholder' => 'Ej. Tipos de lámparas']) ?>
        <?= parcial('campo', ['nombre' => 'resumen', 'id' => 'nueva-resumen', 'etiqueta' => 'Resumen', 'icono' => 'fa-align-left', 'valor' => (string) ($vl['resumen'] ?? ''),
            'error' => $el['resumen'] ?? null, 'maxlength' => 150, 'placeholder' => 'Ej. Incandescente, fluorescente y LED.',
            'ayuda' => 'Una frase corta que se ve debajo del título.']) ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-primary" data-ev-cargando="Guardando…"><i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar lección</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
