<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Grados Académicos';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
if (!empty($idNivel)) $qs['id_nivel'] = $idNivel;
$qs['pagina'] = '';
$basePagina = url('/grados') . '?' . http_build_query($qs);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-sort-numeric-up me-2"></i>Grados Académicos</h3>
      <p>Grados por nivel educativo (ej: 1ro de Primaria, 6to de Secundaria).</p>
    </div>
    <a href="<?= url('/grados/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nuevo Grado
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/grados') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 260px;"
           placeholder="Buscar por nombre..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <select name="id_nivel" class="form-select" style="max-width: 220px;">
      <option value="">Todos los niveles</option>
      <?php foreach ($niveles as $nv): ?>
        <option value="<?= (int) $nv['id_nivel'] ?>" <?= (int) ($idNivel ?? 0) === (int) $nv['id_nivel'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($nv['nombre']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Buscar</button>
    <?php if (($buscar ?? '') !== '' || !empty($idNivel)): ?>
      <a href="<?= url('/grados') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Nivel</th>
          <th>Grado</th>
          <th style="width: 90px;">Orden</th>
          <th style="width: 140px;">Cursos</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($grados)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">No hay grados registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($grados as $g): ?>
            <tr>
              <td><span class="badge bg-secondary"><?= htmlspecialchars($g['nombre_nivel']) ?></span></td>
              <td class="text-start fw-semibold"><?= htmlspecialchars($g['nombre']) ?></td>
              <td><?= (int) $g['orden'] ?></td>
              <td><span class="badge bg-info text-dark"><?= (int) $g['total_cursos'] ?> paralelo(s)</span></td>
              <td>
                <a href="<?= url('/grados/editar?id=' . (int) $g['id_grado']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $g['id_grado'] ?>"
                        data-nombre="<?= htmlspecialchars($g['nombre'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($grados), (int) $total, 'grado', 'grados') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/grados/eliminar') ?>',
      idKey: 'id_grado'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
