<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Niveles Educativos';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$basePagina = url('/niveles') . (($buscar ?? '') !== '' ? '?buscar=' . urlencode($buscar) . '&pagina=' : '?pagina=');
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-sitemap me-2"></i>Niveles Educativos</h3>
      <p>Organización institucional: Inicial, Primaria, Secundaria, etc.</p>
    </div>
    <a href="<?= url('/niveles/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nuevo Nivel
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/niveles') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 320px;"
           placeholder="Buscar por nombre..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== ''): ?>
      <a href="<?= url('/niveles') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th style="width: 80px;">ID</th>
          <th>Nombre</th>
          <th style="width: 160px;">Grados asociados</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($niveles)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-4">No hay niveles registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($niveles as $n): ?>
            <tr>
              <td><?= (int) $n['id_nivel'] ?></td>
              <td class="text-start fw-semibold"><?= htmlspecialchars($n['nombre']) ?></td>
              <td><span class="badge bg-secondary"><?= (int) $n['total_grados'] ?> grado(s)</span></td>
              <td>
                <a href="<?= url('/niveles/editar?id=' . (int) $n['id_nivel']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $n['id_nivel'] ?>"
                        data-nombre="<?= htmlspecialchars($n['nombre'], ENT_QUOTES) ?>"
                        title="Eliminar">
                  <i class="fas fa-trash"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($niveles), (int) $total, 'nivel', 'niveles') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/niveles/eliminar') ?>',
      idKey: 'id_nivel'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
