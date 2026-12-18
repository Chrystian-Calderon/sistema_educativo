<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Matrículas';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (!empty($idGestion)) $qs['id_gestion'] = $idGestion;
if (!empty($idCurso)) $qs['id_curso'] = $idCurso;
if (($tipoIngreso ?? '') !== '') $qs['tipo_ingreso'] = $tipoIngreso;
if (($estadoMatricula ?? '') !== '') $qs['estado_matricula'] = $estadoMatricula;
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
$qs['pagina'] = '';
$basePagina = url('/matriculas') . '?' . http_build_query($qs);

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-clipboard-list me-2"></i>Matrículas</h3>
      <p>Inscripción de estudiantes nuevos, antiguos y traslados por gestión (RF-05).</p>
    </div>
    <a href="<?= url('/matriculas/nuevo') ?>" class="btn btn-primary">
      <i class="fas fa-plus me-2"></i>Nueva Matrícula
    </a>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/matriculas') ?>">
    <select name="id_gestion" class="form-select" style="max-width: 200px;">
      <option value="">Todas las gestiones</option>
      <?php foreach ($gestiones as $g): ?>
        <option value="<?= (int) $g['id_gestion'] ?>" <?= (int) ($idGestion ?? 0) === (int) $g['id_gestion'] ? 'selected' : '' ?>>
          <?= (int) $g['anio'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="id_curso" class="form-select" style="max-width: 280px;">
      <option value="">Todos los cursos</option>
      <?php foreach ($cursos as $c): ?>
        <option value="<?= (int) $c['id_curso_paralelo'] ?>" <?= (int) ($idCurso ?? 0) === (int) $c['id_curso_paralelo'] ? 'selected' : '' ?>>
          <?= (int) $c['anio'] ?> · <?= htmlspecialchars($c['nombre_nivel'] . ' ' . $c['nombre_grado'] . ' ' . $c['paralelo']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="tipo_ingreso" class="form-select" style="max-width: 160px;">
      <option value="">Todo ingreso</option>
      <?php foreach (['NUEVO', 'ANTIGUO', 'TRASLADO'] as $t): ?>
        <option value="<?= $t ?>" <?= ($tipoIngreso ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
    <select name="estado_matricula" class="form-select" style="max-width: 170px;">
      <option value="">Todo estado</option>
      <?php foreach (['INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO'] as $t): ?>
        <option value="<?= $t ?>" <?= ($estadoMatricula ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="buscar" class="form-control" style="max-width: 240px;"
           placeholder="Estudiante (apellido, CI)..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <?php if (!empty($idGestion) || !empty($idCurso) || ($tipoIngreso ?? '') !== '' || ($estadoMatricula ?? '') !== '' || ($buscar ?? '') !== ''): ?>
      <a href="<?= url('/matriculas') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1"></i>Limpiar
      </a>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Gestión</th>
          <th>Estudiante</th>
          <th>CI</th>
          <th>Curso</th>
          <th>Ingreso</th>
          <th>Fecha</th>
          <th>Estado</th>
          <th>Notas</th>
          <th width="140">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($matriculas)): ?>
          <tr>
            <td colspan="9" class="text-center text-muted py-4">No hay matrículas registradas.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($matriculas as $m): ?>
            <tr>
              <td><span class="badge bg-dark"><?= (int) $m['anio'] ?></span></td>
              <td class="text-start fw-semibold">
                <a href="<?= url('/estudiantes/detalle?id=' . (int) $m['id_estudiante']) ?>" class="text-decoration-none">
                  <?= htmlspecialchars($m['est_ap'] . ' ' . ($m['est_am'] ?? '') . ', ' . $m['est_nombres']) ?>
                </a>
              </td>
              <td><?= htmlspecialchars($m['est_ci']) ?></td>
              <td class="text-start">
                <span class="badge bg-secondary"><?= htmlspecialchars($m['nombre_nivel']) ?></span>
                <?= htmlspecialchars($m['nombre_grado']) ?>
                <span class="badge bg-primary"><?= $m['paralelo'] ?></span>
              </td>
              <td><span class="badge badge-tipo-ingreso-<?= $m['tipo_ingreso'] ?>"><?= $m['tipo_ingreso'] ?></span></td>
              <td><?= htmlspecialchars($m['fecha_matricula']) ?></td>
              <td><span class="badge badge-matricula-<?= $m['estado_matricula'] ?>"><?= $m['estado_matricula'] ?></span></td>
              <td><span class="badge bg-light text-dark"><?= (int) $m['total_notas'] ?></span></td>
              <td>
                <a href="<?= url('/matriculas/editar?id=' . (int) $m['id_matricula']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Editar">
                  <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-sm btn-outline-danger btn-eliminar"
                        data-id="<?= (int) $m['id_matricula'] ?>"
                        data-nombre="<?= htmlspecialchars($m['est_ap'] . ' ' . $m['est_nombres'], ENT_QUOTES) ?>"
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

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($matriculas), (int) $total, 'matrícula', 'matrículas') ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar la matrícula de <strong id="nombreEliminar"></strong>? Solo es posible si no tiene calificaciones.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/matriculas/eliminar') ?>',
      idKey: 'id_matricula'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
