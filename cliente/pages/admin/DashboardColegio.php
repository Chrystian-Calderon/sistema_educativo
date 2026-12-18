<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Dashboard';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h3>
      <p>Resumen general del colegio<?= $gestionActiva !== null ? ' — Gestión ' . (int) $gestionActiva['anio'] : '' ?>.</p>
    </div>
  </div>

  <?php if ($gestionActiva === null): ?>
    <div class="alert alert-warning">
      <i class="fas fa-exclamation-triangle me-2"></i>
      No hay ninguna gestión en estado <strong>ACTIVA</strong>.
      <a href="<?= url('/gestiones/nuevo') ?>">Crear una gestión</a> para poder matricular estudiantes.
    </div>
  <?php else: ?>
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Gestión activa</h4>
        <a href="<?= url('/gestiones/detalle?id=' . (int) $gestionActiva['id_gestion']) ?>" class="btn btn-sm btn-outline-primary">
          Ver detalle
        </a>
      </div>
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-md-3">
            <span class="badge bg-dark fs-6"><?= (int) $gestionActiva['anio'] ?></span>
            <div class="text-muted small mt-1">
              <?= htmlspecialchars($gestionActiva['fecha_inicio']) ?> → <?= htmlspecialchars($gestionActiva['fecha_fin']) ?>
            </div>
          </div>
          <div class="col-md-9">
            <div class="d-flex gap-2 flex-wrap">
              <?php foreach ($trimestres as $t): ?>
                <span class="badge badge-estado-trimestre-<?= $t['estado'] ?> fs-6">
                  T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
                </span>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Estudiantes activos</div>
        <div class="display-6 fw-bold text-primary"><?= (int) $datos['estudiantes'] ?></div>
        <a href="<?= url('/estudiantes') ?>" class="small">Ver padrón</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Matrículas (gestión activa)</div>
        <div class="display-6 fw-bold text-success"><?= (int) $datos['matriculas'] ?></div>
        <a href="<?= url('/matriculas') ?>" class="small">Ver matrículas</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Docentes activos</div>
        <div class="display-6 fw-bold text-info"><?= (int) $datos['docentes'] ?></div>
        <a href="<?= url('/docentes') ?>" class="small">Ver plantel</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Asignaciones de materias</div>
        <div class="display-6 fw-bold text-warning"><?= (int) $datos['asignaciones'] ?></div>
        <a href="<?= url('/asignaciones') ?>" class="small">Ver asignaciones</a>
      </div></div>
    </div>
  </div>

  <div class="row mt-2">
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Estructura académica</div>
        <div class="fs-5 fw-bold">
          <?= (int) $datos['niveles'] ?> niveles · <?= (int) $datos['grados'] ?> grados · <?= (int) $datos['cursos'] ?> cursos
        </div>
        <a href="<?= url('/gestiones') ?>" class="small">Ver gestiones</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Tutores registrados</div>
        <div class="fs-5 fw-bold"><?= (int) $datos['tutores'] ?></div>
        <a href="<?= url('/tutores') ?>" class="small">Ver tutores</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Materias</div>
        <div class="fs-5 fw-bold"><?= (int) $datos['materias'] ?></div>
        <a href="<?= url('/materias') ?>" class="small">Ver materias</a>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Notas registradas</div>
        <div class="fs-5 fw-bold">
          <?= (int) $datos['notas'] ?>
          <small class="text-muted fs-6">(<?= (int) $datos['notas_publicadas'] ?> publicadas)</small>
        </div>
        <a href="<?= url('/notas') ?>" class="small">Ver notas</a>
      </div></div>
    </div>
  </div>

  <div class="row mt-2" id="graficosDashboard">
    <div class="col-lg-6 mb-3">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Matrículas por curso (gestión activa)</h6></div>
        <div class="card-body"><canvas id="chartMatriculasCurso" height="220"></canvas></div>
      </div>
    </div>
    <div class="col-lg-6 mb-3">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Estudiantes por nivel</h6></div>
        <div class="card-body"><canvas id="chartEstudiantesNivel" height="220"></canvas></div>
      </div>
    </div>
    <div class="col-lg-6 mb-3">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Matrículas por gestión</h6></div>
        <div class="card-body"><canvas id="chartMatriculasGestion" height="220"></canvas></div>
      </div>
    </div>
    <div class="col-lg-6 mb-3">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0"><i class="fas fa-star me-2"></i>Promedio publicado por materia</h6></div>
        <div class="card-body"><canvas id="chartPromedioMaterias" height="220"></canvas></div>
      </div>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>
<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', async function () {
  const paleta = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1', '#20c997', '#fd7e14', '#0dcaf0'];
  const charts = {};
  const vacio = (id) => {
    const c = document.getElementById(id);
    if (!c) return;
    c.parentElement.insertAdjacentHTML('beforeend',
      '<div class="text-center text-muted py-4">Sin datos para mostrar.</div>');
    c.remove();
  };

  try {
    const resp = await fetch('<?= url('/dashboard-colegio/data') ?>');
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    const json = await resp.json();
    if (!json.success) throw new Error(json.message || 'Error');
    const d = json.data;

    const etiquetas = (arr) => arr.map(x => x.etiqueta);
    const valores = (arr) => arr.map(x => Number(x.total));

    if (d.matriculasPorCurso.length) {
      charts.curso = new Chart(document.getElementById('chartMatriculasCurso'), {
        type: 'bar',
        data: {
          labels: etiquetas(d.matriculasPorCurso),
          datasets: [{ label: 'Matrículas', data: valores(d.matriculasPorCurso), backgroundColor: '#0d6efd' }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    } else { vacio('chartMatriculasCurso'); }

    if (d.estudiantesPorNivel.length) {
      charts.nivel = new Chart(document.getElementById('chartEstudiantesNivel'), {
        type: 'doughnut',
        data: {
          labels: etiquetas(d.estudiantesPorNivel),
          datasets: [{ data: valores(d.estudiantesPorNivel), backgroundColor: paleta }]
        },
        options: { plugins: { legend: { position: 'right' } } }
      });
    } else { vacio('chartEstudiantesNivel'); }

    if (d.matriculasPorGestion.length) {
      charts.gestion = new Chart(document.getElementById('chartMatriculasGestion'), {
        type: 'line',
        data: {
          labels: etiquetas(d.matriculasPorGestion),
          datasets: [{
            label: 'Matrículas',
            data: valores(d.matriculasPorGestion),
            borderColor: '#198754',
            backgroundColor: 'rgba(25,135,84,.15)',
            fill: true,
            tension: .3
          }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    } else { vacio('chartMatriculasGestion'); }

    if (d.promedioPorMateria.length) {
      charts.materia = new Chart(document.getElementById('chartPromedioMaterias'), {
        type: 'bar',
        data: {
          labels: etiquetas(d.promedioPorMateria),
          datasets: [{ label: 'Promedio', data: valores(d.promedioPorMateria), backgroundColor: '#ffc107' }]
        },
        options: {
          indexAxis: 'y',
          plugins: { legend: { display: false } },
          scales: { x: { beginAtZero: true, max: 100 } }
        }
      });
    } else { vacio('chartPromedioMaterias'); }
  } catch (err) {
    console.error('dashboard data:', err);
    ['chartMatriculasCurso', 'chartEstudiantesNivel', 'chartMatriculasGestion', 'chartPromedioMaterias'].forEach(vacio);
  }
});
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
