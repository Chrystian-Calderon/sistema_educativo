<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Asignación de Materias';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (!empty($idGestion)) $qs['id_gestion'] = $idGestion;
if (!empty($idCurso)) $qs['id_curso'] = $idCurso;
if (!empty($idDocente)) $qs['id_docente'] = $idDocente;
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
$qs['pagina'] = '';
$basePagina = url('/asignaciones') . '?' . http_build_query($qs);

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-tasks me-2"></i>Asignación de Materias</h3>
      <p>Vincula materia + docente titular a un curso-paralelo con carga horaria (RF-06 / CU-04).</p>
    </div>
    <a href="<?= url('/asignaciones/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nueva Asignación
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/asignaciones') ?>">
    <select name="id_gestion" class="form-select" style="max-width: 180px;">
      <option value="">Todas las gestiones</option>
      <?php foreach ($gestiones as $g): ?>
        <option value="<?= (int) $g['id_gestion'] ?>" <?= (int) ($idGestion ?? 0) === (int) $g['id_gestion'] ? 'selected' : '' ?>>
          <?= (int) $g['anio'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="id_curso" class="form-select" style="max-width: 270px;">
      <option value="">Todos los cursos</option>
      <?php foreach ($cursos as $c): ?>
        <option value="<?= (int) $c['id_curso_paralelo'] ?>" <?= (int) ($idCurso ?? 0) === (int) $c['id_curso_paralelo'] ? 'selected' : '' ?>>
          <?= (int) $c['anio'] ?> · <?= htmlspecialchars($c['nombre_nivel'] . ' ' . $c['nombre_grado'] . ' ' . $c['paralelo']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="id_docente" class="form-select" style="max-width: 240px;">
      <option value="">Todos los docentes</option>
      <?php foreach ($docentes as $d): ?>
        <option value="<?= (int) $d['id_docente'] ?>" <?= (int) ($idDocente ?? 0) === (int) $d['id_docente'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($d['apellido_paterno'] . ' ' . ($d['apellido_materno'] ?? '') . ', ' . $d['nombres']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <?php if (!empty($idGestion) || !empty($idCurso) || !empty($idDocente) || ($buscar ?? '') !== ''): ?>
      <a href="<?= url('/asignaciones') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Gestión</th>
          <th>Curso</th>
          <th>Materia</th>
          <th>Docente Titular</th>
          <th>Horas/sem.</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($asignaciones)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">No hay asignaciones registradas.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($asignaciones as $a): ?>
            <tr>
              <td><span class="badge bg-dark"><?= (int) $a['anio'] ?></span></td>
              <td class="text-start">
                <span class="badge bg-secondary"><?= htmlspecialchars($a['nombre_nivel']) ?></span>
                <?= htmlspecialchars($a['nombre_grado']) ?>
                <span class="badge bg-primary"><?= $a['paralelo'] ?></span>
              </td>
              <td class="text-start">
                <strong><?= htmlspecialchars($a['nombre_materia']) ?></strong>
                <?php if (!empty($a['area_materia'])): ?>
                  <br><small class="text-muted"><?= htmlspecialchars($a['area_materia']) ?></small>
                <?php endif; ?>
              </td>
              <td class="text-start">
                <?= htmlspecialchars($a['doc_ap'] . ' ' . ($a['doc_am'] ?? '') . ', ' . $a['doc_nombres']) ?>
                <?php if ($a['doc_estado'] !== 'ACTIVO'): ?>
                  <span class="badge bg-warning text-dark">INACTIVO</span>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-info text-dark"><?= (int) $a['horas_semanales'] ?>h</span></td>
              <td>
                <a href="<?= url('/asignaciones/editar?id=' . (int) $a['id_asignacion']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $a['id_asignacion'] ?>"
                        data-nombre="<?= htmlspecialchars($a['nombre_materia'] . ' — ' . $a['nombre_grado'] . ' ' . $a['paralelo'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($asignaciones), (int) $total, 'asignación', 'asignaciones') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar la asignación de <strong id="nombreEliminar"></strong>? Se eliminarán también sus criterios de evaluación y calificaciones asociadas.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/asignaciones/eliminar') ?>',
      idKey: 'id_asignacion'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
