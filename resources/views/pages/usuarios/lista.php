<?php
/**
 * @var array $filtros @var array $resultado @var array<string, string> $roles @var int $idPropio
 * @var array $errores @var ?array $alerta @var array $flash
 */
$estados = ['ACTIVO' => 'Activa', 'INACTIVO' => 'Desactivada', 'PENDIENTE' => 'Pendiente', 'RECHAZADO' => 'Rechazada'];
$hayFiltros = array_filter($filtros) !== [];
?>
<?= parcial('encabezado_pagina', [
    'titulo'    => 'Usuarios',
    'subtitulo' => 'Cuentas de tu institución. El personal solicita su cuenta y tú la aceptas en Solicitudes; los alumnos se registran desde la app con el código de su grupo.',
    'acciones'  => '<a class="btn btn-ev-primary" href="' . e(url('/usuarios/solicitudes')) . '"><i class="fa-solid fa-user-clock" aria-hidden="true"></i> Ver solicitudes</a>',
]) ?>

<?= parcial('alerta_formulario', ['alerta' => $alerta, 'flash' => $flash]) ?>

<!-- Filtros -->
<form class="ev-card mb-3" method="get" action="<?= e(url('/usuarios')) ?>" role="search" data-ev-filtro-vivo="#resultados-usuarios">
  <div class="row g-3 align-items-end">
    <div class="col-md-5">
      <?= parcial('campo', ['nombre' => 'buscar', 'id' => 'filtro-buscar', 'etiqueta' => 'Buscar', 'icono' => 'fa-magnifying-glass', 'valor' => $filtros['buscar'],
          'placeholder' => 'Nombre o correo', 'sinOpcional' => true, 'maxlength' => 60]) ?>
    </div>
    <div class="col-sm-6 col-md-3">
      <?= parcial('campo', ['nombre' => 'rol', 'id' => 'filtro-rol', 'etiqueta' => 'Rol', 'tipo' => 'select', 'icono' => 'fa-id-badge', 'opciones' => $roles,
          'opcionVacia' => 'Todos', 'valor' => $filtros['rol'], 'sinOpcional' => true]) ?>
    </div>
    <div class="col-sm-6 col-md-2">
      <?= parcial('campo', ['nombre' => 'estado', 'id' => 'filtro-estado', 'etiqueta' => 'Estado', 'tipo' => 'select', 'icono' => 'fa-toggle-on', 'opciones' => $estados,
          'opcionVacia' => 'Todos', 'valor' => $filtros['estado'], 'sinOpcional' => true]) ?>
    </div>
    <div class="col-md-2 d-flex gap-2 pb-3">
      <!-- Con JavaScript la tabla se actualiza al escribir o elegir; el botón queda para quien no lo tenga. -->
      <noscript><button type="submit" class="btn btn-ev-secondary"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filtrar</button></noscript>
      <a class="btn btn-ev-texto" href="<?= e(url('/usuarios')) ?>" data-ev-limpiar-filtros<?= $hayFiltros ? '' : ' hidden' ?>><i class="fa-solid fa-xmark" aria-hidden="true"></i> Quitar filtros</a>
    </div>
  </div>
</form>

<!-- Tabla -->
<div class="ev-card ev-card-sin-relleno" data-aos="fade-up">
 <div id="resultados-usuarios" data-ev-resultados aria-live="polite">
  <?php if ($resultado['elementos'] === []): ?>
    <?= parcial('estado_vacio', [
        'icono'   => $hayFiltros ? 'fa-magnifying-glass' : 'fa-users',
        'titulo'  => $hayFiltros ? 'Ningún usuario coincide con los filtros' : 'Aún no hay usuarios',
        'mensaje' => $hayFiltros ? 'Prueba con otra búsqueda o quita los filtros.' : 'Cuando aceptes una solicitud de cuenta, aparecerá aquí.',
    ]) ?>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover ev-table">
      <thead>
        <tr><th scope="col">Persona</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col">Teléfono</th><th scope="col">Alta</th><th scope="col" class="ev-col-acciones"><span class="visually-hidden">Acciones</span></th></tr>
      </thead>
      <tbody>
      <?php foreach ($resultado['elementos'] as $u):
          $nombre = trim($u['nombre'] . ' ' . $u['apellido']);
          $esPropio = (int) $u['id'] === $idPropio; ?>
        <tr>
          <td>
            <div class="ev-persona">
              <span class="ev-avatar"><?= e(iniciales($u['nombre'], $u['apellido'])) ?></span>
              <span class="ev-min-0">
                <span class="ev-persona-nombre d-block"><?= e($nombre) ?><?= $esPropio ? ' <span class="ev-texto-gris fw-normal">(tú)</span>' : '' ?></span>
                <span class="ev-persona-sub d-block"><?= e($u['correo']) ?></span>
              </span>
            </div>
          </td>
          <td><?= e($u['rolEtiqueta']) ?></td>
          <td><?= parcial('insignia', ['texto' => texto('estado_usuario', $u['estado']), 'tono' => texto('insignia_estado_usuario', $u['estado'])]) ?></td>
          <td class="text-nowrap"><?= e($u['telefono'] ?? '—') ?></td>
          <td class="text-nowrap"><?= e(fecha_local($u['creadoEn'])) ?></td>
          <td class="ev-col-acciones">
            <?php if ($u['estado'] === 'PENDIENTE'): ?>
              <a class="btn btn-ev-texto btn-sm" href="<?= e(url('/usuarios/solicitudes')) ?>">Revisar solicitud</a>
            <?php elseif ($esPropio): ?>
              <a class="btn btn-ev-texto btn-sm" href="<?= e(url('/perfil')) ?>">Mi perfil</a>
            <?php elseif ($u['estado'] === 'ACTIVO'): ?>
              <button type="button" class="btn btn-ev-secondary btn-sm text-danger" data-ev-confirmar-accion="modal-estado"
                      data-ev-accion="<?= e(url('/usuarios/' . $u['id'] . '/estado')) ?>" data-ev-valor="INACTIVO"
                      data-ev-titulo="¿Desactivar la cuenta de <?= e($nombre) ?>?"
                      data-ev-mensaje="No podrá iniciar sesión y se cerrarán sus sesiones abiertas. Puedes volver a activarla cuando quieras."
                      data-ev-boton="Sí, desactivar"><i class="fa-solid fa-user-slash" aria-hidden="true"></i> Desactivar</button>
            <?php elseif ($u['estado'] === 'INACTIVO'): ?>
              <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-confirmar-accion="modal-activar"
                      data-ev-accion="<?= e(url('/usuarios/' . $u['id'] . '/estado')) ?>" data-ev-valor="ACTIVO"
                      data-ev-titulo="¿Activar la cuenta de <?= e($nombre) ?>?"
                      data-ev-mensaje="Podrá volver a iniciar sesión con su contraseña."
                      data-ev-boton="Sí, activar"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Activar</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?= parcial('paginacion', [
      'pagina' => (int) $resultado['pagina'], 'totalPaginas' => (int) $resultado['totalPaginas'], 'total' => (int) $resultado['total'],
      'porPagina' => (int) $resultado['porPagina'], 'ruta' => '/usuarios', 'consulta' => $filtros,
  ]) ?>
 </div>
</div>

<?= parcial('modal_confirmar', ['id' => 'modal-estado', 'variante' => 'danger', 'icono' => 'fa-user-slash', 'iconoBoton' => 'fa-user-slash', 'campoValor' => 'estado', 'boton' => 'Sí, desactivar']) ?>
<?= parcial('modal_confirmar', ['id' => 'modal-activar', 'variante' => 'primary', 'icono' => 'fa-user-check', 'iconoBoton' => 'fa-user-check', 'campoValor' => 'estado', 'boton' => 'Sí, activar']) ?>
