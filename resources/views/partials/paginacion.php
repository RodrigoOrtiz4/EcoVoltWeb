<?php
/**
 * Pie de tabla con paginación.
 * @var int $pagina @var int $totalPaginas @var int $total @var int $porPagina
 * @var string $ruta @var array<string, string> $consulta filtros actuales
 */
$desde = $total === 0 ? 0 : ($pagina - 1) * $porPagina + 1;
$hasta = min($total, $pagina * $porPagina);
$enlace = static fn (int $p): string => url($ruta) . '?' . http_build_query(array_filter($consulta) + ['pagina' => $p]);
?>
<div class="ev-tabla-pie">
  <span><?= $total === 0 ? 'Sin resultados' : "Mostrando {$desde}–{$hasta} de {$total}" ?></span>
  <?php if ($totalPaginas > 1): ?>
  <nav aria-label="Paginación">
    <ul class="pagination pagination-sm">
      <li class="page-item<?= $pagina <= 1 ? ' disabled' : '' ?>">
        <a class="page-link" href="<?= e($enlace(max(1, $pagina - 1))) ?>" aria-label="Página anterior"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
      </li>
      <?php for ($p = max(1, $pagina - 2); $p <= min($totalPaginas, $pagina + 2); $p++): ?>
        <li class="page-item<?= $p === $pagina ? ' active' : '' ?>"<?= $p === $pagina ? ' aria-current="page"' : '' ?>>
          <a class="page-link" href="<?= e($enlace($p)) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item<?= $pagina >= $totalPaginas ? ' disabled' : '' ?>">
        <a class="page-link" href="<?= e($enlace(min($totalPaginas, $pagina + 1))) ?>" aria-label="Página siguiente"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
</div>
