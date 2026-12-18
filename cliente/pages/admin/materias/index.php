<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Materias';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
if (($areaSel ?? '') !== '') $qs['area'] = $areaSel;
$qs['pagina'] = '';
$basePagina = url('/materias') . '?' . http_build_query($qs);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-book me-2"></i>Materias</h3>
      <p>Catálogo de asignaturas por área académica (RF-06).</p>
    </div>
    <a href="<?= url('/materias/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nueva Materia
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/materias') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 300px;"
           placeholder="Nombre o código..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <select name="area" class="form-select" style="max-width: 280px;">
      <option value="">Todas las áreas</option>
      <?php foreach ($areas as $ar): ?>
        <option value="<?= htmlspecialchars($ar) ?>" <?= ($areaSel ?? '') === $ar ? 'selected' : '' ?>>
          <?= htmlspecialchars($ar) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== '' || ($areaSel ?? '') !== ''): ?>
      <a href="<?= url('/materias') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th style="width: 90px;">Código</th>
          <th>Nombre</th>
          <th>Área</th>
          <th style="width: 130px;">Asignaciones</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($materias)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">No hay materias registradas.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($materias as $m): ?>
            <tr>
              <td>
                <?php if (!empty($m['codigo'])): ?>
                  <span class="badge bg-dark"><?= htmlspecialchars($m['codigo']) ?></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="text-start fw-semibold"><?= htmlspecialchars($m['nombre']) ?></td>
              <td><?= htmlspecialchars($m['area'] ?? '—') ?></td>
              <td><span class="badge bg-info text-dark"><?= (int) $m['total_asignaciones'] ?></span></td>
              <td>
                <a href="<?= url('/materias/editar?id=' . (int) $m['id_materia']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $m['id_materia'] ?>"
                        data-nombre="<?= htmlspecialchars($m['nombre'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($materias), (int) $total, 'materia', 'materias') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/materias/eliminar') ?>',
      idKey: 'id_materia'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
