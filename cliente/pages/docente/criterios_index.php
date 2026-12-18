<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['DOCENTE']);

$pageTitle = 'Criterios de Evaluación';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$bloqueado = $trimestreSel !== null && $trimestreSel['estado'] === 'CERRADO';
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-list-ol me-2"></i>Criterios de Evaluación (CU-05)</h3>
      <p>Defina las actividades y su ponderación por trimestre. La suma no puede superar el 100%.</p>
    </div>
    <?php if ($asignacion !== null && $trimestreSel !== null && !$bloqueado): ?>
      <a href="<?= url('/docente/criterios/nuevo?id_asignacion=' . (int) $idAsignacion . '&id_trimestre=' . (int) $idTrimestre) ?>"
         class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nuevo Criterio
      </a>
    <?php endif; ?>
  </div>

  <!-- Selector -->
  <form class="filtros-bar" method="get" action="<?= url('/docente/criterios') ?>">
    <select name="id_asignacion" class="form-select" style="max-width: 340px;" required>
      <option value="">Seleccione una materia...</option>
      <?php foreach ($asignaciones as $a): ?>
        <option value="<?= (int) $a['id_asignacion'] ?>" <?= (int) $idAsignacion === (int) $a['id_asignacion'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($a['anio'] . ' · ' . $a['nombre_materia'] . ' — ' . $a['nombre_grado'] . ' ' . $a['paralelo']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($trimestres)): ?>
      <select name="id_trimestre" class="form-select" style="max-width: 240px;">
        <?php foreach ($trimestres as $t): ?>
          <option value="<?= (int) $t['id_trimestre'] ?>" <?= (int) $idTrimestre === (int) $t['id_trimestre'] ? 'selected' : '' ?>>
            T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Ver criterios</button>
  </form>

  <?php if ($asignacion === null): ?>
    <div class="alert alert-info">
      <i class="fas fa-info-circle me-2"></i>Seleccione una materia para ver o crear sus criterios de evaluación.
    </div>
  <?php else: ?>

    <?php if ($bloqueado): ?>
      <div class="alert alert-warning">
        <i class="fas fa-lock me-2"></i>
        El trimestre está <strong>CERRADO</strong>: los criterios son inmutables (RNF-05). Solo consulta.
      </div>
    <?php endif; ?>

    <div class="card mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-3 align-items-center">
          <div>
            <span class="detalle-label">Materia</span>
            <div class="detalle-valor"><?= htmlspecialchars($asignacion['nombre_materia']) ?></div>
          </div>
          <div>
            <span class="detalle-label">Curso</span>
            <div class="detalle-valor">
              <?= htmlspecialchars($asignacion['nombre_nivel'] . ' ' . $asignacion['nombre_grado']) ?>
              <span class="badge bg-primary"><?= $asignacion['paralelo'] ?></span>
            </div>
          </div>
          <div>
            <span class="detalle-label">Gestión</span>
            <div class="detalle-valor">
              <?= (int) $asignacion['anio'] ?>
              <span class="badge bg-dark"><?= $asignacion['estado_gestion'] ?></span>
            </div>
          </div>
          <div class="ms-auto text-end">
            <span class="detalle-label">Suma de ponderaciones</span>
            <div>
              <span class="badge <?= abs($sumaPonderacion - 100) < 0.01 ? 'bg-success' : ($sumaPonderacion > 100 ? 'bg-danger' : 'bg-info text-dark') ?> fs-6">
                <?= number_format($sumaPonderacion, 2) ?>%
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover table-bordered align-middle text-center">
        <thead>
          <tr>
            <th>#</th>
            <th>Actividad</th>
            <th>Dimensión</th>
            <th>Puntaje máx.</th>
            <th>Ponderación</th>
            <th>Fecha</th>
            <th width="140">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($criterios)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                Sin criterios para este trimestre. Cree la primera actividad.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($criterios as $i => $c): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td class="text-start fw-semibold"><?= htmlspecialchars($c['nombre_actividad']) ?></td>
                <td><?= htmlspecialchars($c['dimension'] ?? '—') ?></td>
                <td><?= number_format((float) $c['puntaje_maximo'], 2) ?></td>
                <td><span class="badge bg-dark"><?= number_format((float) $c['ponderacion'], 2) ?>%</span></td>
                <td><?= htmlspecialchars($c['fecha_evaluacion'] ?? '—') ?></td>
                <td>
                  <?php if (!$bloqueado): ?>
                    <a href="<?= url('/docente/criterios/editar?id=' . (int) $c['id_criterio']) ?>"
                       class="btn btn-sm btn-outline-primary" title="Editar">
                      <i class="fas fa-edit"></i>
                    </a>
                    <button class="btn btn-sm btn-outline-danger btn-eliminar"
                            data-id="<?= (int) $c['id_criterio'] ?>"
                            data-nombre="<?= htmlspecialchars($c['nombre_actividad'], ENT_QUOTES) ?>"
                            title="Eliminar">
                      <i class="fas fa-trash"></i>
                    </button>
                  <?php else: ?>
                    <span class="text-muted"><i class="fas fa-lock"></i></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="mt-3">
      <a href="<?= url('/docente/notas?id_asignacion=' . (int) $idAsignacion . '&id_trimestre=' . (int) $idTrimestre) ?>"
         class="btn btn-outline-success">
        <i class="fas fa-pen-square me-2"></i>Ir al registro de notas
      </a>
    </div>

  <?php endif; ?>
</div>

<?= colegioToastContainer() ?>
<?= colegioModalEliminar('¿Seguro que deseas eliminar el criterio <strong id="nombreEliminar"></strong>? También se eliminarán las calificaciones granulares asociadas.') ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    colegioInitEliminar({
      url: '<?= url('/docente/criterios/eliminar') ?>',
      idKey: 'id_criterio'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
