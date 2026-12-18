<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$nombreEstudiante = trim($nota['est_ap'] . ' ' . ($nota['est_am'] ?? '') . ', ' . $nota['est_nombres']);
$pageTitle = 'Nota: ' . $nombreEstudiante;
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
$sumaPonderaciones = 0.0;
$sumaNotas = 0.0;
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-star me-2"></i>Detalle de Nota Trimestral</h3>
      <p>
        <?= htmlspecialchars($nombreEstudiante) ?> ·
        <?= htmlspecialchars($nota['nombre_materia']) ?> ·
        T<?= (int) $nota['trimestre_numero'] ?> (<?= htmlspecialchars($nota['trimestre_nombre']) ?>)
      </p>
    </div>
    <a href="<?= url('/notas') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <!-- Resumen -->
  <div class="row mb-4">
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Nota final del trimestre</div>
        <div class="display-6 fw-bold text-primary"><?= number_format((float) $nota['nota_final_trimestre'], 2) ?></div>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Estado de la nota</div>
        <div class="mt-2">
          <span class="badge badge-nota-<?= $nota['estado'] ?> fs-6"><?= $nota['estado'] ?></span>
        </div>
        <?php if ($nota['fecha_cierre'] !== null): ?>
          <small class="text-muted">Cerrada: <?= htmlspecialchars($nota['fecha_cierre']) ?></small>
        <?php endif; ?>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Trimestre</div>
        <div class="detalle-valor">
          <span class="badge badge-estado-trimestre-<?= $nota['trimestre_estado'] ?> fs-6">
            <?= $nota['trimestre_estado'] ?>
          </span>
        </div>
        <small class="text-muted"><?= htmlspecialchars($nota['tr_inicio']) ?> → <?= htmlspecialchars($nota['tr_fin']) ?></small>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body text-center">
        <div class="detalle-label">Curso</div>
        <div class="detalle-valor">
          <?= htmlspecialchars($nota['nombre_nivel'] . ' ' . $nota['nombre_grado']) ?>
          <span class="badge bg-primary"><?= $nota['paralelo'] ?></span>
        </div>
        <small class="text-muted">Gestión <?= (int) $nota['anio'] ?> · Turno <?= htmlspecialchars($turnos[$nota['turno']] ?? $nota['turno']) ?></small>
      </div></div>
    </div>
  </div>

  <div class="row">
    <!-- Desglose por criterios -->
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header">
          <h4 class="mb-0"><i class="fas fa-list-ol me-2"></i>Desglose por criterios del docente (RF-07)</h4>
        </div>
        <div class="card-body">
          <?php if (empty($detalle)): ?>
            <div class="alert alert-info mb-0">
              <i class="fas fa-info-circle me-2"></i>
              Este docente no definió criterios de evaluación para esta materia y trimestre:
              la nota se registró directamente como nota final del trimestre (RF-08).
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover table-bordered align-middle text-center">
                <thead>
                  <tr>
                    <th>Actividad</th>
                    <th>Dimensión</th>
                    <th>Puntaje máx.</th>
                    <th>Ponderación</th>
                    <th>Fecha</th>
                    <th>Obtenido</th>
                    <th>%</th>
                    <th>Observación</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($detalle as $d): ?>
                    <?php
                    $ponderacion = (float) $d['ponderacion'];
                    $puntajeMax = (float) $d['puntaje_maximo'];
                    $obtenido = $d['nota_obtenida'] !== null ? (float) $d['nota_obtenida'] : null;
                    $sumaPonderaciones += $ponderacion;
                    $contribucion = 0.0;
                    if ($obtenido !== null && $puntajeMax > 0) {
                        $contribucion = ($obtenido / $puntajeMax) * $ponderacion;
                        $sumaNotas += $contribucion;
                    }
                    $porcentaje = ($obtenido !== null && $puntajeMax > 0)
                        ? round(($obtenido / $puntajeMax) * 100, 1)
                        : null;
                    ?>
                    <tr>
                      <td class="text-start fw-semibold"><?= htmlspecialchars($d['nombre_actividad']) ?></td>
                      <td><?= htmlspecialchars($d['dimension'] ?? '—') ?></td>
                      <td><?= number_format($puntajeMax, 2) ?></td>
                      <td><?= number_format($ponderacion, 2) ?>%</td>
                      <td><?= htmlspecialchars($d['fecha_evaluacion'] ?? '—') ?></td>
                      <td>
                        <?php if ($obtenido !== null): ?>
                          <strong><?= number_format($obtenido, 2) ?></strong>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($porcentaje !== null): ?>
                          <span class="badge <?= $porcentaje >= 60 ? 'bg-success' : 'bg-danger' ?>">
                            <?= $porcentaje ?>%
                          </span>
                        <?php else: ?>—<?php endif; ?>
                      </td>
                      <td class="text-start"><small><?= htmlspecialchars($d['observacion'] ?? '') ?></small></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr class="table-light">
                    <td colspan="4" class="text-end fw-bold">Suma de ponderaciones:</td>
                    <td colspan="4" class="text-start">
                      <span class="badge <?= abs($sumaPonderaciones - 100) < 0.01 ? 'bg-success' : 'bg-warning text-dark' ?>">
                        <?= number_format($sumaPonderaciones, 2) ?>%
                      </span>
                      <?php if (abs($sumaPonderaciones - 100) >= 0.01): ?>
                        <small class="text-muted ms-2">(lo ideal es 100%)</small>
                      <?php endif; ?>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <div class="alert alert-secondary mb-0">
              <i class="fas fa-calculator me-2"></i>
              Nota consolidada recalculada desde criterios:
              <strong><?= number_format($sumaNotas, 2) ?></strong>
              — nota almacenada:
              <strong><?= number_format((float) $nota['nota_final_trimestre'], 2) ?></strong>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Contexto -->
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header">
          <h4 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Ficha</h4>
        </div>
        <div class="card-body">
          <div class="detalle-label">Estudiante</div>
          <div class="detalle-valor mb-3">
            <a href="<?= url('/estudiantes/detalle?id=' . (int) $nota['id_estudiante']) ?>">
              <?= htmlspecialchars($nombreEstudiante) ?>
            </a>
            <br><small class="text-muted">CI <?= htmlspecialchars($nota['est_ci']) ?></small>
          </div>

          <div class="detalle-label">Docente titular</div>
          <div class="detalle-valor mb-3">
            <?= htmlspecialchars($nota['doc_ap'] . ' ' . ($nota['doc_am'] ?? '') . ', ' . $nota['doc_nombres']) ?>
          </div>

          <div class="detalle-label">Materia</div>
          <div class="detalle-valor mb-3">
            <?= htmlspecialchars($nota['nombre_materia']) ?>
            <?php if (!empty($nota['codigo_materia'])): ?>
              <span class="badge bg-dark"><?= htmlspecialchars($nota['codigo_materia']) ?></span>
            <?php endif; ?>
          </div>

          <div class="detalle-label">Matrícula</div>
          <div class="detalle-valor">
            <small><?= htmlspecialchars($nota['fecha_matricula']) ?></small>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h4 class="mb-0"><i class="fas fa-layer-group me-2"></i>Otras notas del estudiante (misma gestión)</h4>
        </div>
        <div class="card-body">
          <?php if (empty($otrasNotas)): ?>
            <div class="text-muted small">Sin otras notas registradas.</div>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($otrasNotas as $on): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                  <div>
                    <small class="fw-semibold">T<?= (int) $on['trimestre_numero'] ?> · <?= htmlspecialchars($on['nombre_materia']) ?></small>
                  </div>
                  <div class="text-end">
                    <strong><?= number_format((float) $on['nota_final_trimestre'], 2) ?></strong>
                    <br><span class="badge badge-nota-<?= $on['estado'] ?>" style="font-size: 10px;"><?= $on['estado'] ?></span>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>
<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
