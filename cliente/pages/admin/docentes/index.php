<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Plantel Docente';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
if (($estado ?? '') !== '') $qs['estado'] = $estado;
$qs['pagina'] = '';
$basePagina = url('/docentes') . '?' . http_build_query($qs);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-chalkboard-teacher me-2"></i>Plantel Docente</h3>
      <p>Registro de profesores de la institución (RF-06).</p>
    </div>
    <a href="<?= url('/docentes/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nuevo Docente
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/docentes') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 340px;"
           placeholder="Apellidos, CI o especialidad..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <select name="estado" class="form-select" style="max-width: 180px;">
      <option value="">Todos los estados</option>
      <option value="ACTIVO" <?= ($estado ?? '') === 'ACTIVO' ? 'selected' : '' ?>>ACTIVO</option>
      <option value="INACTIVO" <?= ($estado ?? '') === 'INACTIVO' ? 'selected' : '' ?>>INACTIVO</option>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== '' || ($estado ?? '') !== ''): ?>
      <a href="<?= url('/docentes') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>CI</th>
          <th>Apellidos y Nombres</th>
          <th>Especialidad</th>
          <th>Teléfono</th>
          <th>Correo</th>
          <th>Estado</th>
          <th>Asignaciones</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($docentes)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No hay docentes registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($docentes as $d): ?>
            <tr>
              <td><?= htmlspecialchars($d['ci']) ?></td>
              <td class="text-start fw-semibold">
                <?= htmlspecialchars($d['apellido_paterno'] . ' ' . ($d['apellido_materno'] ?? '') . ', ' . $d['nombres']) ?>
              </td>
              <td><?= htmlspecialchars($d['especialidad'] ?? '—') ?></td>
              <td><?= htmlspecialchars($d['telefono']) ?></td>
              <td><?= htmlspecialchars($d['correo'] ?? '—') ?></td>
              <td>
                <span class="badge <?= $d['estado'] === 'ACTIVO' ? 'bg-success' : 'bg-secondary' ?>">
                  <?= $d['estado'] ?>
                </span>
              </td>
              <td><span class="badge bg-info text-dark"><?= (int) $d['total_asignaciones'] ?></span></td>
              <td>
                <a href="<?= url('/docentes/editar?id=' . (int) $d['id_docente']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $d['id_docente'] ?>"
                        data-nombre="<?= htmlspecialchars($d['apellido_paterno'] . ' ' . $d['nombres'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($docentes), (int) $total, 'docente', 'docentes') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/docentes/eliminar') ?>',
      idKey: 'id_docente'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
