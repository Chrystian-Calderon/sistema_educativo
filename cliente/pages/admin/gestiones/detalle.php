<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$pageTitle = 'Detalle de Gestión ' . $gestion['anio'];
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-calendar-check me-2"></i>Gestión <?= (int) $gestion['anio'] ?></h3>
      <p>Trimestres (RF-01) y cursos paralelos (RF-02) de la gestión.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= url('/gestiones/editar?id=' . (int) $gestion['id_gestion']) ?>" class="btn btn-outline-primary">
        <i class="fas fa-edit me-2"></i>Editar Gestión
      </a>
      <a href="<?= url('/gestiones') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Volver
      </a>
    </div>
  </div>

  <!-- Datos de la gestión -->
  <div class="row mb-4">
    <div class="col-md-3 mb-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="detalle-label">Año</div>
          <div class="detalle-valor fs-4"><?= (int) $gestion['anio'] ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="detalle-label">Periodo</div>
          <div class="detalle-valor">
            <?= htmlspecialchars($gestion['fecha_inicio']) ?> → <?= htmlspecialchars($gestion['fecha_fin']) ?>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="detalle-label">Estado</div>
          <div class="detalle-valor">
            <span class="badge badge-estado-gestion-<?= $gestion['estado'] ?> fs-6"><?= $gestion['estado'] ?></span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="detalle-label">Cursos aperturados</div>
          <div class="detalle-valor fs-4"><?= count($cursos) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Trimestres -->
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h4 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Trimestres</h4>
      <?php if (count($trimestres) < 3): ?>
        <button class="btn btn-sm btn-primary" id="btnGenerarTrimestres">
          <i class="fas fa-magic me-1"></i>Generar trimestres
        </button>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (empty($trimestres)): ?>
        <div class="alert alert-warning mb-0">
          <i class="fas fa-exclamation-triangle me-2"></i>
          Esta gestión no tiene trimestres. Genere los tres para habilitar la evaluación.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle text-center">
            <thead>
              <tr>
                <th style="width: 60px;">N°</th>
                <th>Nombre</th>
                <th>Inicio</th>
                <th>Fin</th>
                <th style="width: 130px;">Estado</th>
                <th style="width: 240px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($trimestres as $t): ?>
                <tr>
                  <td class="fw-bold"><?= (int) $t['numero'] ?></td>
                  <td class="text-start"><?= htmlspecialchars($t['nombre']) ?></td>
                  <td>
                    <input type="date" class="form-control form-control-sm fecha-inicio"
                           data-id="<?= (int) $t['id_trimestre'] ?>"
                           value="<?= htmlspecialchars($t['fecha_inicio']) ?>">
                  </td>
                  <td>
                    <input type="date" class="form-control form-control-sm fecha-fin"
                           data-id="<?= (int) $t['id_trimestre'] ?>"
                           value="<?= htmlspecialchars($t['fecha_fin']) ?>">
                  </td>
                  <td>
                    <span class="badge badge-estado-trimestre-<?= $t['estado'] ?>">
                      <?= $t['estado'] ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary btn-guardar-trimestre"
                            data-id="<?= (int) $t['id_trimestre'] ?>"
                            title="Guardar fechas">
                      <i class="fas fa-save"></i>
                    </button>
                    <?php if ($t['estado'] === 'ABIERTO'): ?>
                      <button class="btn btn-sm btn-outline-danger btn-cerrar-trimestre"
                              data-id="<?= (int) $t['id_trimestre'] ?>"
                              data-nombre="<?= htmlspecialchars($t['nombre'], ENT_QUOTES) ?>"
                              title="Cerrar trimestre (RNF-05)">
                        <i class="fas fa-lock"></i>
                      </button>
                    <?php else: ?>
                      <button class="btn btn-sm btn-outline-success btn-abrir-trimestre"
                              data-id="<?= (int) $t['id_trimestre'] ?>"
                              data-nombre="<?= htmlspecialchars($t['nombre'], ENT_QUOTES) ?>"
                              title="Reabrir trimestre">
                        <i class="fas fa-lock-open"></i>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="alert alert-secondary mb-0">
          <i class="fas fa-shield-alt me-2"></i>
          Al <strong>cerrar</strong> un trimestre las calificaciones quedan inmodificables para los
          docentes (requisito RNF-05).
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Cursos paralelos -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h4 class="mb-0"><i class="fas fa-chalkboard me-2"></i>Cursos Paralelos</h4>
      <a href="<?= url('/cursos/nuevo?gestion=' . (int) $gestion['id_gestion']) ?>" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1"></i>Abrir curso
      </a>
    </div>
    <div class="card-body">
      <?php if (empty($cursos)): ?>
        <div class="alert alert-info mb-0">
          <i class="fas fa-info-circle me-2"></i>
          No hay cursos aperturados en esta gestión.
          <a href="<?= url('/cursos/nuevo?gestion=' . (int) $gestion['id_gestion']) ?>">Abrir el primero</a>.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle text-center">
            <thead>
              <tr>
                <th>Nivel</th>
                <th>Grado</th>
                <th>Paralelo</th>
                <th>Turno</th>
                <th>Cupo</th>
                <th>Matriculados</th>
                <th>Ocupación</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cursos as $c): ?>
                <?php
                $ocupacion = (int) $c['cupo_maximo'] > 0
                    ? round(((int) $c['matriculados'] / (int) $c['cupo_maximo']) * 100)
                    : 0;
                $barClass = $ocupacion >= 100 ? 'bg-danger' : ($ocupacion >= 80 ? 'bg-warning' : 'bg-success');
                ?>
                <tr>
                  <td><span class="badge bg-secondary"><?= htmlspecialchars($c['nombre_nivel']) ?></span></td>
                  <td class="text-start fw-semibold"><?= htmlspecialchars($c['nombre_grado']) ?></td>
                  <td><span class="badge bg-primary"><?= $c['paralelo'] ?></span></td>
                  <td><?= htmlspecialchars($turnos[$c['turno']] ?? $c['turno']) ?></td>
                  <td><?= (int) $c['cupo_maximo'] ?></td>
                  <td><?= (int) $c['matriculados'] ?></td>
                  <td style="min-width: 140px;">
                    <div class="progress" style="height: 8px;">
                      <div class="progress-bar <?= $barClass ?>" style="width: <?= min(100, $ocupacion) ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $ocupacion ?>%</small>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var idGestion = <?= (int) $gestion['id_gestion'] ?>;

    function datosTrimestre(id) {
      var fila = document.querySelector('.fecha-inicio[data-id="' + id + '"]');
      var filaFin = document.querySelector('.fecha-fin[data-id="' + id + '"]');
      return {
        id_trimestre: id,
        fecha_inicio: fila ? fila.value : '',
        fecha_fin: filaFin ? filaFin.value : ''
      };
    }

    async function guardarTrimestre(id, estado) {
      var payload = datosTrimestre(id);
      payload.estado = estado;
      try {
        var result = await colegioEnviar('<?= url('/gestiones/trimestre-actualizar') ?>', 'PUT', payload);
        colegioToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(function () { window.location.reload(); }, 800);
      } catch (e) {
        console.error(e);
        colegioToast('Error al guardar el trimestre.', 'error');
      }
    }

    document.querySelectorAll('.btn-guardar-trimestre').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        var estadoActual = this.closest('tr').querySelector('.badge').textContent.trim();
        guardarTrimestre(id, estadoActual);
      });
    });

    document.querySelectorAll('.btn-cerrar-trimestre').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        var nombre = this.getAttribute('data-nombre');
        if (confirm('¿Cerrar "' + nombre + '"? Las calificaciones quedarán inmodificables (RNF-05).')) {
          guardarTrimestre(id, 'CERRADO');
        }
      });
    });

    document.querySelectorAll('.btn-abrir-trimestre').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        var nombre = this.getAttribute('data-nombre');
        if (confirm('¿Reabrir "' + nombre + '"? Los docentes podrán modificar calificaciones nuevamente.')) {
          guardarTrimestre(id, 'ABIERTO');
        }
      });
    });

    var btnGenerar = document.getElementById('btnGenerarTrimestres');
    if (btnGenerar) {
      btnGenerar.addEventListener('click', async function () {
        try {
          var result = await colegioEnviar('<?= url('/gestiones/trimestres-generar') ?>', 'POST', {
            id_gestion: idGestion
          });
          colegioToast(result.message, result.success ? 'success' : 'error');
          if (result.success) setTimeout(function () { window.location.reload(); }, 800);
        } catch (e) {
          console.error(e);
          colegioToast('Error al generar los trimestres.', 'error');
        }
      });
    }
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
