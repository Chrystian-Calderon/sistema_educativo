<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Cursos Paralelos';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (!empty($idGestion)) $qs['id_gestion'] = $idGestion;
if (!empty($idGrado)) $qs['id_grado'] = $idGrado;
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
$qs['pagina'] = '';
$basePagina = url('/cursos') . '?' . http_build_query($qs);

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-chalkboard me-2"></i>Cursos Paralelos</h3>
      <p>Apertura de cursos por gestión con paralelo A–D, turno y cupo (RF-02).</p>
    </div>
    <a href="<?= url('/cursos/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Abrir Curso
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/cursos') ?>">
    <select name="id_gestion" class="form-select" style="max-width: 220px;">
      <option value="">Todas las gestiones</option>
      <?php foreach ($gestiones as $g): ?>
        <option value="<?= (int) $g['id_gestion'] ?>" <?= (int) ($idGestion ?? 0) === (int) $g['id_gestion'] ? 'selected' : '' ?>>
          <?= (int) $g['anio'] ?> (<?= $g['estado'] ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <select name="id_grado" class="form-select" style="max-width: 240px;">
      <option value="">Todos los grados</option>
      <?php foreach ($grados as $gr): ?>
        <option value="<?= (int) $gr['id_grado'] ?>" <?= (int) ($idGrado ?? 0) === (int) $gr['id_grado'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($gr['nombre_nivel'] . ' - ' . $gr['nombre']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="buscar" class="form-control" style="max-width: 220px;"
           placeholder="Buscar grado/nivel..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <?php if (!empty($idGestion) || !empty($idGrado) || ($buscar ?? '') !== ''): ?>
      <a href="<?= url('/cursos') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Gestión</th>
          <th>Nivel / Grado</th>
          <th>Paralelo</th>
          <th>Turno</th>
          <th>Cupo</th>
          <th>Matriculados</th>
          <th>Materias</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($cursos)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No hay cursos paralelos registrados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($cursos as $c): ?>
            <tr>
              <td><span class="badge bg-dark"><?= (int) $c['anio'] ?></span></td>
              <td class="text-start">
                <span class="badge bg-secondary"><?= htmlspecialchars($c['nombre_nivel']) ?></span>
                <span class="fw-semibold ms-1"><?= htmlspecialchars($c['nombre_grado']) ?></span>
              </td>
              <td><span class="badge bg-primary fs-6"><?= $c['paralelo'] ?></span></td>
              <td><?= htmlspecialchars($turnos[$c['turno']] ?? $c['turno']) ?></td>
              <td><?= (int) $c['cupo_maximo'] ?></td>
              <td>
                <span class="badge <?= (int) $c['matriculados'] >= (int) $c['cupo_maximo'] ? 'bg-danger' : 'bg-success' ?>">
                  <?= (int) $c['matriculados'] ?>
                </span>
              </td>
              <td><span class="badge bg-info text-dark"><?= (int) $c['total_materias'] ?></span></td>
              <td>
                <a href="<?= url('/cursos/editar?id=' . (int) $c['id_curso_paralelo']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $c['id_curso_paralelo'] ?>"
                        data-nombre="<?= htmlspecialchars($c['nombre_grado'] . ' ' . $c['paralelo'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($cursos), (int) $total, 'curso', 'cursos') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/cursos/eliminar') ?>',
      idKey: 'id_curso_paralelo'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
