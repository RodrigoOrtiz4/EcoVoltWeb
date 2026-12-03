<?php
/**
 * @var string $icono @var string $titulo @var string $mensaje @var string|null $accion HTML ya escapado
 * @var bool|null $siempre  mostrar este texto aunque la API no haya respondido (páginas de error)
 *
 * Si en esta petición la API no respondió, la lista vacía no significa que no haya datos:
 * se dice que no se pudo cargar en lugar de "Aún no tienes…".
 */
if (empty($siempre) && \App\Services\ApiClient::sinServidor()) {
    $icono = 'fa-plug-circle-xmark';
    $titulo = 'No pudimos cargar esta información';
    $mensaje = 'El servidor no respondió. Cuando vuelva a estar disponible, recarga la página para ver tus datos.';
    $accion = null;
}
?>
<div class="ev-vacio">
  <div class="ev-vacio-icono"><i class="fa-solid <?= e($icono ?? 'fa-inbox') ?>" aria-hidden="true"></i></div>
  <p class="chart-titulo"><?= e($titulo) ?></p>
  <p class="form-subtitle mb-0"><?= e($mensaje) ?></p>
  <?php if (!empty($accion)): ?><div class="mt-3"><?= $accion ?></div><?php endif; ?>
</div>
