<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Padres y Tutores';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$basePagina = url('/tutores') . (($buscar ?? '') !== '' ? '?buscar=' . urlencode($buscar) . '&pagina=' : '?pagina=');
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-user-friends me-2"></i>Padres y Tutores</h3>
      <p>Apoderados legales vinculados a uno o más estudiantes (RF-04).</p>
    </div>
    <a href="<?= url('/tutores/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nuevo Tutor
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/tutores') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 340px;"
           placeholder="Apellidos, nombres o CI..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== ''): ?>
      <a href="<?= url('/tutores') ?>" class="btn btn-outline-secondary">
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
          <th>Teléfono Principal</th>
          <th>Correo</th>
          <th>Estudiantes</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tutores)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">No hay tutores registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($tutores as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['ci']) ?></td>
              <td class="text-start fw-semibold">
                <?= htmlspecialchars($t['apellido_paterno'] . ' ' . ($t['apellido_materno'] ?? '') . ', ' . $t['nombres']) ?>
              </td>
              <td><?= htmlspecialchars($t['telefono_principal']) ?></td>
              <td><?= htmlspecialchars($t['correo'] ?? '—') ?></td>
              <td>
                <span class="badge <?= (int) $t['total_estudiantes'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                  <?= (int) $t['total_estudiantes'] ?>
                </span>
              </td>
              <td>
                <a href="<?= url('/tutores/editar?id=' . (int) $t['id_tutor']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $t['id_tutor'] ?>"
                        data-nombre="<?= htmlspecialchars($t['apellido_paterno'] . ' ' . $t['nombres'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($tutores), (int) $total, 'tutor', 'tutores') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar al tutor <strong id="nombreEliminar"></strong>? Se desvinculará de sus estudiantes.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/tutores/eliminar') ?>',
      idKey: 'id_tutor'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
