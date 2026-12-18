<?php
declare(strict_types=1);

/**
 * UI helpers for colegio admin pages (toasts, delete modal, pagination).
 */

function colegioToastContainer(): string
{
    return '<div id="toasts" class="position-fixed top-0 end-0 p-3"></div>';
}

function colegioModalEliminar(string $mensaje = '¿Seguro que deseas eliminar <strong id="nombreEliminar"></strong>?'): string
{
    return <<<HTML
<div class="modal fade" id="confirmarEliminar" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Confirmar eliminación</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        {$mensaje}
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-danger" id="btnConfirmarEliminar">Eliminar</button>
      </div>
    </div>
  </div>
</div>
HTML;
}

function colegioPaginacion(int $paginaActual, int $totalPaginas, string $basePagina, int $mostrados, int $total, string $singular, string $plural): string
{
    if ($totalPaginas <= 1) {
        return $total > 0
            ? '<div class="mt-3"><small class="text-muted">Total: ' . (int) $total . ' ' . htmlspecialchars($plural) . '</small></div>'
            : '';
    }

    ob_start();
    ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
      <small class="text-muted">
        Mostrando <?= (int) $mostrados ?> de <?= (int) $total ?> <?= htmlspecialchars($plural) ?>
        (página <?= (int) $paginaActual ?> de <?= (int) $totalPaginas ?>)
      </small>
      <nav aria-label="Paginación">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= $paginaActual <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $basePagina . max(1, $paginaActual - 1) ?>"><i class="fas fa-chevron-left"></i></a>
          </li>
          <?php
          $paginas = [];
          if ($paginaActual <= 2) {
              for ($i = 1; $i <= min(3, $totalPaginas); $i++) $paginas[] = $i;
          } else {
              $paginas[] = $paginaActual;
              if ($paginaActual + 1 <= $totalPaginas) $paginas[] = $paginaActual + 1;
          }
          if ($totalPaginas > 2) {
              if (!in_array($totalPaginas - 1, $paginas, true)) $paginas[] = $totalPaginas - 1;
              if (!in_array($totalPaginas, $paginas, true)) $paginas[] = $totalPaginas;
          }
          $paginas = array_unique($paginas);
          sort($paginas);
          $ultimaMostrada = 0;
          foreach ($paginas as $p):
              if ($ultimaMostrada > 0 && $p > $ultimaMostrada + 1):
                  echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
              endif;
          ?>
            <li class="page-item <?= $p === $paginaActual ? 'active' : '' ?>">
              <a class="page-link" href="<?= $basePagina . $p ?>"><?= $p ?></a>
            </li>
          <?php $ultimaMostrada = $p; endforeach; ?>
          <li class="page-item <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $basePagina . min($totalPaginas, $paginaActual + 1) ?>"><i class="fas fa-chevron-right"></i></a>
          </li>
        </ul>
      </nav>
    </div>
    <?php
    return ob_get_clean();
}
