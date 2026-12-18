<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Padrón de Estudiantes';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
if (($estado ?? '') !== '') $qs['estado'] = $estado;
$qs['pagina'] = '';
$basePagina = url('/estudiantes') . '?' . http_build_query($qs);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-user-graduate me-2"></i>Padrón de Estudiantes</h3>
      <p>Registro único y permanente del estudiante (RF-03). Busque por apellidos, CI o RUDE.</p>
    </div>
    <a href="<?= url('/estudiantes/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nuevo Estudiante
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/estudiantes') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 340px;"
           placeholder="Apellidos, nombres, CI o RUDE..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <select name="estado" class="form-select" style="max-width: 200px;">
      <option value="">Todos los estados</option>
      <?php foreach (['ACTIVO', 'RETIRADO', 'GRADUADO', 'SUSPENDIDO'] as $est): ?>
        <option value="<?= $est ?>" <?= ($estado ?? '') === $est ? 'selected' : '' ?>><?= $est ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== '' || ($estado ?? '') !== ''): ?>
      <a href="<?= url('/estudiantes') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>RUDE</th>
          <th>CI</th>
          <th>Apellidos y Nombres</th>
          <th>Nacimiento</th>
          <th>Género</th>
          <th>Estado</th>
          <th>Matrículas</th>
          <th width="180">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($estudiantes)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No hay estudiantes registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($estudiantes as $e): ?>
            <tr>
              <td><span class="badge bg-dark"><?= htmlspecialchars($e['codigo_rude'] ?? '—') ?></span></td>
              <td><?= htmlspecialchars($e['ci']) ?></td>
              <td class="text-start fw-semibold">
                <?= htmlspecialchars($e['apellido_paterno'] . ' ' . ($e['apellido_materno'] ?? '') . ', ' . $e['nombres']) ?>
              </td>
              <td><?= htmlspecialchars($e['fecha_nacimiento']) ?></td>
              <td><?= $e['genero'] === 'M' ? 'Masculino' : ($e['genero'] === 'F' ? 'Femenino' : 'Otro') ?></td>
              <td><span class="badge badge-estudiante-<?= $e['estado'] ?>"><?= $e['estado'] ?></span></td>
              <td><span class="badge bg-secondary"><?= (int) $e['total_matriculas'] ?></span></td>
              <td>
                <a href="<?= url('/estudiantes/detalle?id=' . (int) $e['id_estudiante']) ?>"
                   class="btn btn-sm btn-outline-success" title="Detalle e historial">
                  <i class="fas fa-eye"></i>
                </a>
                <a href="<?= url('/estudiantes/editar?id=' . (int) $e['id_estudiante']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $e['id_estudiante'] ?>"
                        data-nombre="<?= htmlspecialchars($e['apellido_paterno'] . ' ' . $e['nombres'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($estudiantes), (int) $total, 'estudiante', 'estudiantes') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar al estudiante <strong id="nombreEliminar"></strong>? Solo es posible si no tiene matrículas.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/estudiantes/eliminar') ?>',
      idKey: 'id_estudiante'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
