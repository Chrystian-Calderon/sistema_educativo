<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Gestiones Escolares';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
if (($estado ?? '') !== '') $qs['estado'] = $estado;
$qs['pagina'] = '';
$basePagina = url('/gestiones') . '?' . http_build_query($qs);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-calendar me-2"></i>Gestiones Escolares</h3>
      <p>Ciclos escolares anuales con sus tres trimestres (RF-01).</p>
    </div>
    <a href="<?= url('/gestiones/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nueva Gestión
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/gestiones') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 180px;"
           placeholder="Año (ej: 2026)..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <select name="estado" class="form-select" style="max-width: 220px;">
      <option value="">Todos los estados</option>
      <?php foreach (['PLANIFICACION', 'ACTIVA', 'CERRADA'] as $est): ?>
        <option value="<?= $est ?>" <?= ($estado ?? '') === $est ? 'selected' : '' ?>><?= $est ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <?php if (($buscar ?? '') !== '' || ($estado ?? '') !== ''): ?>
      <a href="<?= url('/gestiones') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Año</th>
          <th>Inicio</th>
          <th>Fin</th>
          <th>Estado</th>
          <th>Trimestres</th>
          <th>Cursos</th>
          <th width="180">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($gestiones)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No hay gestiones registradas.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($gestiones as $g): ?>
            <tr>
              <td class="fw-bold"><?= (int) $g['anio'] ?></td>
              <td><?= htmlspecialchars($g['fecha_inicio']) ?></td>
              <td><?= htmlspecialchars($g['fecha_fin']) ?></td>
              <td><span class="badge badge-estado-gestion-<?= $g['estado'] ?>"><?= $g['estado'] ?></span></td>
              <td><span class="badge bg-secondary"><?= (int) $g['total_trimestres'] ?>/3</span></td>
              <td><span class="badge bg-info text-dark"><?= (int) $g['total_cursos'] ?></span></td>
              <td>
                <a href="<?= url('/gestiones/detalle?id=' . (int) $g['id_gestion']) ?>"
                   class="btn btn-sm btn-outline-success" title="Detalle y trimestres">
                  <i class="fas fa-eye"></i>
                </a>
                <a href="<?= url('/gestiones/editar?id=' . (int) $g['id_gestion']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $g['id_gestion'] ?>"
                        data-nombre="<?= htmlspecialchars($g['anio'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($gestiones), (int) $total, 'gestión', 'gestiones') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar la gestión <strong id="nombreEliminar"></strong>? Solo es posible si no tiene trimestres ni cursos.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/gestiones/eliminar') ?>',
      idKey: 'id_gestion'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
