<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Notas Trimestrales';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$qs = [];
if (!empty($idGestion)) $qs['id_gestion'] = $idGestion;
if (!empty($idTrimestre)) $qs['id_trimestre'] = $idTrimestre;
if (!empty($idCurso)) $qs['id_curso'] = $idCurso;
if (!empty($idMateria)) $qs['id_materia'] = $idMateria;
if (($estado ?? '') !== '') $qs['estado'] = $estado;
if (($buscar ?? '') !== '') $qs['buscar'] = $buscar;
$qs['pagina'] = '';
$basePagina = url('/notas') . '?' . http_build_query($qs);

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-star me-2"></i>Notas Trimestrales</h3>
      <p>Consulta de calificaciones consolidadas por estudiante, materia y trimestre (solo lectura).</p>
    </div>
  </div>

  <div class="alert alert-secondary">
    <i class="fas fa-info-circle me-2"></i>
    La captura de criterios y notas corresponde al módulo del <strong>Docente</strong> (Fase 2).
    Aquí solo se consultan los resultados y se gestionan los estados de trimestre desde
    <a href="<?= url('/gestiones') ?>">Gestiones</a>.
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/notas') ?>">
    <select name="id_gestion" class="form-select" style="max-width: 180px;" id="selectGestion">
      <option value="">Todas las gestiones</option>
      <?php foreach ($gestiones as $g): ?>
        <option value="<?= (int) $g['id_gestion'] ?>" <?= (int) ($idGestion ?? 0) === (int) $g['id_gestion'] ? 'selected' : '' ?>>
          <?= (int) $g['anio'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="id_trimestre" class="form-select" style="max-width: 220px;">
      <option value="">Todos los trimestres</option>
      <?php foreach ($trimestres as $t): ?>
        <option value="<?= (int) $t['id_trimestre'] ?>" <?= (int) ($idTrimestre ?? 0) === (int) $t['id_trimestre'] ? 'selected' : '' ?>>
          T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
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
    <select name="id_materia" class="form-select" style="max-width: 220px;">
      <option value="">Todas las materias</option>
      <?php foreach ($materias as $m): ?>
        <option value="<?= (int) $m['id_materia'] ?>" <?= (int) ($idMateria ?? 0) === (int) $m['id_materia'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($m['nombre']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="estado" class="form-select" style="max-width: 170px;">
      <option value="">Todo estado</option>
      <option value="BORRADOR" <?= ($estado ?? '') === 'BORRADOR' ? 'selected' : '' ?>>BORRADOR</option>
      <option value="PUBLICADA" <?= ($estado ?? '') === 'PUBLICADA' ? 'selected' : '' ?>>PUBLICADA</option>
    </select>
    <input type="text" name="buscar" class="form-control" style="max-width: 230px;"
           placeholder="Estudiante..." value="<?= htmlspecialchars($buscar ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <a href="<?= url('/notas') ?>" class="btn btn-outline-secondary"><i class="fas fa-times me-1"></i>Limpiar</a>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th>Gestión</th>
          <th>Trimestre</th>
          <th>Estudiante</th>
          <th>Curso</th>
          <th>Materia</th>
          <th>Docente</th>
          <th>Nota Final</th>
          <th>Estado</th>
          <th>Detalle</th>
          <th width="80">Ver</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($notas)): ?>
          <tr>
            <td colspan="10" class="text-center text-muted py-4">No hay notas registradas con los filtros aplicados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($notas as $n): ?>
            <tr>
              <td><span class="badge bg-dark"><?= (int) $n['anio'] ?></span></td>
              <td>
                <span class="badge badge-estado-trimestre-<?= $n['trimestre_estado'] ?>">
                  T<?= (int) $n['trimestre_numero'] ?>
                </span>
              </td>
              <td class="text-start fw-semibold">
                <?= htmlspecialchars($n['est_ap'] . ' ' . ($n['est_am'] ?? '') . ', ' . $n['est_nombres']) ?>
                <br><small class="text-muted">CI <?= htmlspecialchars($n['est_ci']) ?></small>
              </td>
              <td class="text-start">
                <span class="badge bg-secondary"><?= htmlspecialchars($n['nombre_nivel']) ?></span>
                <?= htmlspecialchars($n['nombre_grado']) ?>
                <span class="badge bg-primary"><?= $n['paralelo'] ?></span>
              </td>
              <td class="text-start"><?= htmlspecialchars($n['nombre_materia']) ?></td>
              <td class="text-start">
                <small><?= htmlspecialchars($n['doc_ap'] . ' ' . ($n['doc_am'] ?? '')) ?></small>
              </td>
              <td>
                <span class="fw-bold fs-5"><?= number_format((float) $n['nota_final_trimestre'], 2) ?></span>
              </td>
              <td><span class="badge badge-nota-<?= $n['estado'] ?>"><?= $n['estado'] ?></span></td>
              <td>
                <?php if ((int) $n['notas_detalle'] > 0): ?>
                  <span class="badge bg-info text-dark"><?= (int) $n['notas_detalle'] ?> criterio(s)</span>
                <?php else: ?>
                  <span class="badge bg-light text-muted">Directa</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?= url('/notas/detalle?id=' . (int) $n['id_nota_trimestral']) ?>"
                   class="btn btn-sm btn-outline-primary" title="Ver detalle">
                  <i class="fas fa-eye"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($notas), (int) $total, 'nota', 'notas') ?>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    // Al cambiar gestión, limpiar trimestre seleccionado (se recarga con submit)
    var selGestion = document.getElementById('selectGestion');
    if (selGestion) {
      selGestion.addEventListener('change', function () {
        var selTrim = document.querySelector('select[name="id_trimestre"]');
        if (selTrim) selTrim.value = '';
      });
    }
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
