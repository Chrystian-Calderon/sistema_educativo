<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['DOCENTE']);

$nombreDocente = $docente !== null
    ? trim($docente['apellido_paterno'] . ' ' . ($docente['apellido_materno'] ?? '') . ', ' . $docente['nombres'])
    : 'Docente';
$pageTitle = 'Mi Panel';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-chalkboard-teacher me-2"></i>Hola, <?= htmlspecialchars($nombreDocente) ?></h3>
      <p>
        <?php if ($docente !== null && !empty($docente['especialidad'])): ?>
          Especialidad: <?= htmlspecialchars($docente['especialidad']) ?> ·
        <?php endif; ?>
        <?= count($asignaciones) ?> asignación(es) de materia.
      </p>
    </div>
  </div>

  <?php if ($gestionActiva !== null): ?>
    <div class="card mb-4">
      <div class="card-header">
        <h4 class="mb-0">
          <i class="fas fa-calendar-alt me-2"></i>Gestión <?= (int) $gestionActiva['anio'] ?>
        </h4>
      </div>
      <div class="card-body">
        <div class="d-flex gap-2 flex-wrap">
          <?php foreach ($trimestres as $t): ?>
            <span class="badge badge-estado-trimestre-<?= $t['estado'] ?> fs-6">
              T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
            </span>
          <?php endforeach; ?>
          <?php if (empty($trimestres)): ?>
            <span class="text-muted small">Sin trimestres registrados en la gestión activa.</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-warning">
      <i class="fas fa-exclamation-triangle me-2"></i>
      No hay una gestión <strong>ACTIVA</strong>: la secretaría debe abrir el año escolar antes de registrar notas.
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-book me-2"></i>Mis materias</h4>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
          <thead>
            <tr>
              <th>Gestión</th>
              <th>Materia</th>
              <th>Curso</th>
              <th>Alumnos</th>
              <th>Criterios</th>
              <th>Notas publicadas</th>
              <th width="240">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($asignaciones)): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-4">
                  No tiene asignaciones de materia registradas. Contacte a la secretaría.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($asignaciones as $a): ?>
                <tr>
                  <td>
                    <span class="badge bg-dark"><?= (int) $a['anio'] ?></span>
                    <?php if ($a['estado_gestion'] !== 'ACTIVA'): ?>
                      <span class="badge bg-secondary"><?= $a['estado_gestion'] ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-start">
                    <strong><?= htmlspecialchars($a['nombre_materia']) ?></strong>
                    <?php if (!empty($a['codigo_materia'])): ?>
                      <br><small class="text-muted"><?= htmlspecialchars($a['codigo_materia']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td class="text-start">
                    <span class="badge bg-secondary"><?= htmlspecialchars($a['nombre_nivel']) ?></span>
                    <?= htmlspecialchars($a['nombre_grado']) ?>
                    <span class="badge bg-primary"><?= $a['paralelo'] ?></span>
                  </td>
                  <td><span class="badge bg-info text-dark"><?= (int) $a['alumnos'] ?></span></td>
                  <td><span class="badge bg-light text-dark border"><?= (int) $a['criterios'] ?></span></td>
                  <td><span class="badge bg-success"><?= (int) $a['notas_publicadas'] ?></span></td>
                  <td>
                    <a href="<?= url('/docente/criterios?id_asignacion=' . (int) $a['id_asignacion']) ?>"
                       class="btn btn-sm btn-outline-primary me-1" title="Criterios">
                      <i class="fas fa-list-ol me-1"></i>Criterios
                    </a>
                    <a href="<?= url('/docente/notas?id_asignacion=' . (int) $a['id_asignacion']) ?>"
                       class="btn btn-sm btn-outline-success" title="Notas">
                      <i class="fas fa-pen-square me-1"></i>Notas
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>
<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
