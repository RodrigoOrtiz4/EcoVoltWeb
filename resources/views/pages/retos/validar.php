<?php
/**
 * Envíos de retos de los alumnos del Docente: validar (uno, los seleccionados o todos) o rechazar.
 * Los filtros se aplican sin recargar la página; cada formulario lleva los filtros actuales
 * en campos ocultos para volver a la misma vista.
 *
 * @var array{estado: string, grupo: string, reto: string} $filtros  @var array<string, string> $estados
 * @var list<array> $envios los de esta página  @var list<array> $pendientes todos los por validar del filtro
 * @var array $paginacion  @var list<array> $misRetos  @var list<array> $misGrupos  @var int $porValidar
 * @var array $errores  @var array $viejo  @var ?array $alerta  @var array $flash  @var ?string $modal
 */
$porValidarVista = $filtros['estado'] === 'por_validar';
$enPagina = array_values(array_filter($envios, static fn (array $e): bool => $e['estado'] === 'por_validar'));
$puntosTodos = array_sum(array_map(static fn (array $e): int => $e['reto']['puntos'], $pendientes));
$ocultos = static function () use ($filtros, $paginacion): string {
    $html = campo_csrf();
    foreach ($filtros + ['pagina' => (string) $paginacion['pagina']] as $clave => $valor) {
        $html .= '<input type="hidden" name="f_' . e($clave) . '" value="' . e($valor) . '">';
    }
    return $html;
};
$tipos = ['escuela' => ['Escuela', 'fa-school'], 'hogar' => ['Casa', 'fa-house']];
$plural = static fn (int $n, string $uno, string $varios): string => $n . ' ' . ($n === 1 ? $uno : $varios);
?>
<div class="ev-envios-columna"><!-- título, pestañas y lista en una columna centrada -->
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Retos',
    'subtitulo' => 'Revisa lo que enviaron tus alumnos. Al validar se dan los puntos; si rechazas, di qué corregir y podrán enviarlo otra vez.',
]) ?>

<?= parcial('retos_secciones', ['activa' => 'validar', 'porValidar' => $porValidar]) ?>

<?= parcial('alerta_formulario', ['alerta' => !empty($modal) ? null : $alerta, 'flash' => $flash]) ?>

<div class="ev-card ev-card-sin-relleno ev-envios-tarjeta" data-aos="fade-up">
  <form class="ev-tabla-cabecera" method="get" action="<?= e(url('/retos/validar')) ?>" data-ev-filtro-vivo="#resultados-envios" role="search">
    <div class="ev-segmentado ev-segmentado-largo" role="radiogroup" aria-label="Estado">
      <?php foreach ($estados as $valor => $texto): ?>
        <input type="radio" class="btn-check" name="estado" id="estado-<?= e($valor) ?>" value="<?= e($valor) ?>"<?= $filtros['estado'] === $valor ? ' checked' : '' ?>>
        <label for="estado-<?= e($valor) ?>"><?= e($texto) ?></label>
      <?php endforeach; ?>
    </div>
    <div class="ev-filtro-compacto">
      <label class="visually-hidden" for="filtro-grupo">Grupo</label>
      <select class="form-select" id="filtro-grupo" name="grupo">
        <option value="">Todos los grupos</option>
        <?php foreach ($misGrupos as $g): ?>
          <option value="<?= (int) $g['id'] ?>"<?= $filtros['grupo'] === (string) $g['id'] ? ' selected' : '' ?>><?= e($g['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="ev-filtro-compacto">
      <label class="visually-hidden" for="filtro-reto">Reto</label>
      <select class="form-select" id="filtro-reto" name="reto">
        <option value="">Todos los retos</option>
        <?php foreach ($misRetos as $x): ?>
          <option value="<?= (int) $x['id'] ?>"<?= $filtros['reto'] === (string) $x['id'] ? ' selected' : '' ?>><?= e($x['titulo']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-ev-secondary btn-sm">Ver</button></noscript>
  </form>

  <div id="resultados-envios" data-ev-resultados aria-live="polite">
    <?php if ($envios === []): ?>
      <?= parcial('estado_vacio', $porValidarVista
          ? ['icono' => 'fa-clipboard-check', 'titulo' => 'No hay envíos por validar', 'mensaje' => 'Cuando tus alumnos envíen un reto desde la app, aparecerá aquí.']
          : ['icono' => 'fa-magnifying-glass', 'titulo' => 'No hay envíos con esos filtros', 'mensaje' => 'Prueba con otro estado, grupo o reto.']) ?>
    <?php else: ?>
      <?php if ($pendientes !== []): ?>
        <!-- Validar varios: los seleccionados o todos los que se ven -->
        <div class="ev-validar-barra" data-ev-validar-barra>
          <?php if ($enPagina !== []): ?>
          <label class="ev-validar-todos">
            <input type="checkbox" class="form-check-input" data-ev-seleccionar-todos aria-label="Seleccionar los envíos por validar de esta página"> Seleccionar <?= $paginacion['totalPaginas'] > 1 ? 'esta página' : 'todos' ?>
          </label>
          <?php endif; ?>
          <span class="ev-persona-sub" data-ev-seleccion-texto><?= e($plural(count($pendientes), 'envío por validar', 'envíos por validar')) ?> · <?= $puntosTodos ?> puntos</span>
          <span class="ms-auto d-flex flex-wrap gap-2">
            <?php if ($enPagina !== []): ?>
            <button type="button" class="btn btn-ev-secondary btn-sm" disabled data-ev-validar-seleccionados
                    data-ev-confirmar-accion="modal-validar-varios" data-ev-accion="<?= e(url('/retos/validar')) ?>" data-ev-titulo="¿Validar los envíos seleccionados?">
              <i class="fa-solid fa-check" aria-hidden="true"></i> Validar seleccionados</button>
            <?php endif; ?>
            <button type="button" class="btn btn-ev-primary btn-sm"
                    data-ev-confirmar-accion="modal-validar-varios" data-ev-accion="<?= e(url('/retos/validar')) ?>"
                    data-ev-titulo="¿Validar <?= count($pendientes) === 1 ? 'el envío' : 'los ' . count($pendientes) . ' envíos' ?>?"
                    data-ev-mensaje="Se <?= count($pendientes) === 1 ? 'validará 1 reto' : 'validarán ' . count($pendientes) . ' retos' ?> y se darán <?= $puntosTodos ?> puntos a tus alumnos. Revisa antes las fotos que tengan."
                    data-ev-boton="Sí, validar todos" data-ev-valor="<?= e(implode(',', array_column($pendientes, 'id'))) ?>">
              <i class="fa-solid fa-check-double" aria-hidden="true"></i> Validar todos (<?= count($pendientes) ?>)</button>
          </span>
        </div>
      <?php endif; ?>

      <ul class="ev-envios" data-ev-pagina="<?= (int) $paginacion['pagina'] ?>">
        <?php foreach ($envios as $en): $pendiente = $en['estado'] === 'por_validar'; [$tipoTexto, $tipoIcono] = $tipos[$en['reto']['tipo']] ?? $tipos['escuela']; ?>
          <li class="ev-envio" data-ev-envio="<?= (int) $en['id'] ?>" data-ev-puntos="<?= (int) $en['reto']['puntos'] ?>">
            <?php if ($pendiente): ?>
              <input type="checkbox" class="form-check-input ev-envio-marca" value="<?= (int) $en['id'] ?>" data-ev-envio-marca
                     aria-label="Seleccionar el envío de <?= e($en['alumno']['nombre']) ?>">
            <?php endif; ?>
            <?php if ($en['tieneFoto']): $foto = url('/retos/envios/' . $en['id'] . '/foto'); ?>
              <button type="button" class="ev-envio-foto" data-ev-ver-foto="<?= e($foto) ?>" data-ev-pie="<?= e($en['alumno']['nombre'] . ' · ' . $en['reto']['titulo']) ?>"
                      aria-label="Ver la foto de <?= e($en['alumno']['nombre']) ?>">
                <img src="<?= e($foto) ?>" alt="" loading="lazy" width="72" height="72"></button>
            <?php elseif ($en['estado'] !== 'validado'): // al validarse la foto se borra: sin cuadro vacío ?>
              <span class="ev-envio-foto ev-envio-sin-foto" title="Sin foto"><i class="fa-regular fa-image" aria-hidden="true"></i><span class="visually-hidden">Sin foto</span></span>
            <?php endif; ?>
            <div class="ev-envio-cuerpo">
              <p class="ev-persona-nombre mb-0"><?= e($en['alumno']['nombre']) ?>
                <span class="ev-persona-sub fw-normal">· <?= e($en['grupo']['nombre'] ?? 'Sin grupo') ?></span></p>
              <p class="mb-1 ev-envio-titulo"><strong><?= e($en['reto']['titulo']) ?></strong>
                <span class="ev-persona-sub ev-envio-tipo"><i class="fa-solid <?= $tipoIcono ?>" aria-hidden="true"></i> <?= $tipoTexto ?> · <?= (int) $en['reto']['puntos'] ?> pts</span></p>
              <?php if ($en['comentario']): ?><p class="ev-envio-comentario mb-1">“<?= e($en['comentario']) ?>”</p><?php endif; ?>
              <p class="ev-reporte-meta mb-0">
                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> Enviado el <?= e(fecha_local($en['enviadoEn'], true)) ?><?= $en['veces'] > 1 ? ' (' . (int) $en['veces'] . '.ª vez)' : '' ?></span>
                <?php if (!$pendiente): ?><span><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Revisado el <?= e(fecha_local($en['revisadoEn'], true)) ?></span><?php endif; ?>
              </p>
              <?php if ($en['estado'] === 'rechazado' && $en['motivo']): ?>
                <p class="ev-envio-motivo mb-0"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i> <?= e($en['motivo']) ?></p>
              <?php endif; ?>
            </div>
            <div class="ev-envio-acciones">
              <?php if ($pendiente): ?>
                <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-rechazar data-ev-accion="<?= e(url('/retos/envios/' . $en['id'] . '/rechazar')) ?>"
                        data-ev-envio-id="<?= (int) $en['id'] ?>" data-ev-quien="<?= e($en['alumno']['nombre'] . ' · ' . $en['reto']['titulo']) ?>">
                  <i class="fa-solid fa-xmark" aria-hidden="true"></i> Rechazar</button>
                <form method="post" action="<?= e(url('/retos/envios/' . $en['id'] . '/validar')) ?>" data-ev-formulario>
                  <?= $ocultos() ?>
                  <button type="submit" class="btn btn-ev-primary btn-sm" data-ev-cargando="Validando…"><i class="fa-solid fa-check" aria-hidden="true"></i> Validar</button>
                </form>
              <?php else: ?>
                <?= parcial('insignia', $en['estado'] === 'validado' ? ['texto' => 'Validado', 'tono' => 'success', 'icono' => 'fa-circle-check'] : ['texto' => 'Rechazado', 'tono' => 'danger', 'icono' => 'fa-circle-xmark']) ?>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <?= parcial('paginacion', $paginacion) ?>

      <!-- Validar varios (se abre con la barra de arriba) -->
      <div class="modal fade" id="modal-validar-varios" tabindex="-1" aria-labelledby="modal-validar-varios-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <form class="modal-content" method="post" action="" data-ev-formulario>
            <?= $ocultos() ?>
            <input type="hidden" name="envios" data-ev-modal-valor>
            <div class="modal-body pb-2">
              <div class="ev-modal-icono ev-tono-success"><i class="fa-solid fa-check-double" aria-hidden="true"></i></div>
              <h2 class="modal-title" id="modal-validar-varios-titulo" data-ev-modal-titulo>¿Validar envíos?</h2>
              <p class="form-subtitle mb-0" data-ev-modal-mensaje></p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-ev-primary" data-ev-modal-boton data-ev-cargando="Validando…"><i class="fa-solid fa-check" aria-hidden="true"></i> Sí, validar</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
</div>

<!-- Rechazar con motivo -->
<div class="modal fade" id="modal-rechazo" tabindex="-1" aria-labelledby="modal-rechazo-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="<?= e(!empty($viejo['envio']) ? url('/retos/envios/' . (int) $viejo['envio'] . '/rechazar') : '') ?>" novalidate data-ev-formulario>
      <?= $ocultos() ?>
      <div class="modal-header">
        <h2 class="modal-title" id="modal-rechazo-titulo">Rechazar envío</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-0">
        <input type="hidden" name="quien" value="<?= e($viejo['quien'] ?? '') ?>" data-ev-rechazo-quien-campo>
        <p class="ev-persona-sub mb-2" data-ev-rechazo-quien><?= e($viejo['quien'] ?? '') ?></p>
        <div class="ev-field">
          <label class="ev-field-label" for="rechazo-motivo">¿Qué debe corregir?</label>
          <textarea id="rechazo-motivo" name="motivo" class="form-control<?= isset($errores['motivo']) ? ' is-invalid' : '' ?>" rows="3" maxlength="200" required
                    data-ev-requerido="Escribe el motivo para que tu alumno sepa qué corregir." placeholder="Ej. La foto no muestra las luces apagadas."><?= e($viejo['motivo'] ?? '') ?></textarea>
          <div class="ev-field-note<?= isset($errores['motivo']) ? ' is-error' : '' ?>"><?= isset($errores['motivo']) ? e($errores['motivo']) : 'Tu alumno lo verá en la app y podrá enviarlo otra vez.' ?></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ev-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-ev-danger" data-ev-cargando="Rechazando…"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Rechazar</button>
      </div>
    </form>
  </div>
</div>

<!-- Foto de evidencia en grande -->
<div class="modal fade" id="modal-foto-envio" tabindex="-1" aria-labelledby="modal-foto-envio-titulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modal-foto-envio-titulo" data-ev-foto-pie>Foto de evidencia</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body text-center"><img class="ev-envio-foto-grande" src="" alt="Foto de evidencia del reto" data-ev-foto-grande></div>
    </div>
  </div>
</div>
