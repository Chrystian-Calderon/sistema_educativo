<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['DOCENTE']);

$esEdicion = $criterio !== null;
$pageTitle = $esEdicion ? 'Editar Criterio' : 'Nuevo Criterio';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$dimensiones = ['', 'Ser', 'Saber', 'Hacer', 'Decidir'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Criterio' : 'Nuevo Criterio de Evaluación' ?>
      </h3>
      <p>La ponderación de todas las actividades del trimestre no puede superar el 100%.</p>
    </div>
    <a href="<?= url('/docente/criterios' . ($idAsignacionPre > 0 ? '?id_asignacion=' . $idAsignacionPre . '&id_trimestre=' . $idTrimestrePre : '')) ?>"
       class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <?php if ($bloqueado): ?>
    <div class="alert alert-warning">
      <i class="fas fa-lock me-2"></i><?= htmlspecialchars($motivoBloqueo) ?>
    </div>
    <a href="<?= url('/docente/criterios?id_asignacion=' . $idAsignacionPre . '&id_trimestre=' . $idTrimestrePre) ?>"
       class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver a la lista
    </a>
  <?php else: ?>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Datos de la Actividad</h4>
    </div>
    <div class="card-body">
      <form id="formCriterio" novalidate>
        <input type="hidden" id="id_criterio" value="<?= $esEdicion ? (int) $criterio['id_criterio'] : '' ?>">

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="id_asignacion" class="form-label">Materia y curso<span class="required-star">*</span></label>
            <?php if ($esEdicion): ?>
              <input type="text" class="form-control" id="id_asignacion" readonly
                     value="<?= htmlspecialchars(($asignacionSel['anio'] ?? '') . ' · ' . ($asignacionSel['nombre_materia'] ?? '') . ' — ' . ($asignacionSel['nombre_grado'] ?? '') . ' ' . ($asignacionSel['paralelo'] ?? '')) ?>">
            <?php else: ?>
              <select id="id_asignacion" class="form-select" required>
                <option value="">Seleccione...</option>
                <?php foreach ($asignaciones as $a): ?>
                  <option value="<?= (int) $a['id_asignacion'] ?>" <?= (int) $idAsignacionPre === (int) $a['id_asignacion'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($a['anio'] . ' · ' . $a['nombre_materia'] . ' — ' . $a['nombre_grado'] . ' ' . $a['paralelo']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>
          <div class="col-md-3 mb-3">
            <label for="id_trimestre" class="form-label">Trimestre<span class="required-star">*</span></label>
            <?php if ($esEdicion): ?>
              <input type="text" class="form-control" id="id_trimestre" readonly
                     value="<?= htmlspecialchars('T' . (int) ($criterio['trimestre_numero'] ?? 0) . ' — ' . ($criterio['trimestre_nombre'] ?? '') . ' (' . ($criterio['trimestre_estado'] ?? '') . ')') ?>">
            <?php else: ?>
              <select id="id_trimestre" class="form-select" required>
                <option value="">Seleccione...</option>
                <?php foreach ($trimestres as $t): ?>
                  <option value="<?= (int) $t['id_trimestre'] ?>" <?= (int) $idTrimestrePre === (int) $t['id_trimestre'] ? 'selected' : '' ?>>
                    T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Ponderación ya usada</label>
            <div class="form-control-plaintext fw-bold">
              <?= number_format($sumaPonderacion, 2) ?>%
              <small class="text-muted">(disponible: <?= number_format(max(0, 100 - $sumaPonderacion), 2) ?>%)</small>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-5 mb-3">
            <label for="nombre_actividad" class="form-label">Actividad<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="nombre_actividad" required maxlength="100"
                   placeholder="Ej: Examen Parcial 1"
                   value="<?= htmlspecialchars($criterio['nombre_actividad'] ?? '') ?>">
          </div>
          <div class="col-md-3 mb-3">
            <label for="dimension" class="form-label">Dimensión</label>
            <select id="dimension" class="form-select">
              <?php foreach ($dimensiones as $d): ?>
                <option value="<?= htmlspecialchars($d) ?>" <?= ($criterio['dimension'] ?? '') === $d ? 'selected' : '' ?>>
                  <?= $d === '' ? '— Sin dimensión —' : htmlspecialchars($d) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 mb-3">
            <label for="puntaje_maximo" class="form-label">Puntaje máx.<span class="required-star">*</span></label>
            <input type="number" class="form-control" id="puntaje_maximo" required min="1" step="0.01"
                   value="<?= $esEdicion ? number_format((float) $criterio['puntaje_maximo'], 2, '.', '') : '100' ?>">
          </div>
          <div class="col-md-2 mb-3">
            <label for="ponderacion" class="form-label">Ponderación %<span class="required-star">*</span></label>
            <input type="number" class="form-control" id="ponderacion" required min="0.01" max="100" step="0.01"
                   value="<?= $esEdicion ? number_format((float) $criterio['ponderacion'], 2, '.', '') : '' ?>">
          </div>
        </div>

        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="fecha_evaluacion" class="form-label">Fecha de evaluación</label>
            <input type="date" class="form-control" id="fecha_evaluacion"
                   value="<?= htmlspecialchars($criterio['fecha_evaluacion'] ?? '') ?>">
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/docente/criterios' . ($idAsignacionPre > 0 ? '?id_asignacion=' . $idAsignacionPre . '&id_trimestre=' . $idTrimestrePre : '')) ?>"
             class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Criterio' : 'Registrar Criterio' ?>
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php endif; ?>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var esEdicion = document.getElementById('id_criterio').value !== '';

    colegioFormulario({
      formId: 'formCriterio',
      url: esEdicion ? '<?= url('/docente/criterios/actualizar') ?>' : '<?= url('/docente/criterios/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          nombre_actividad: document.getElementById('nombre_actividad').value.trim(),
          dimension: document.getElementById('dimension').value,
          puntaje_maximo: document.getElementById('puntaje_maximo').value,
          ponderacion: document.getElementById('ponderacion').value,
          fecha_evaluacion: document.getElementById('fecha_evaluacion').value
        };
        if (esEdicion) {
          p.id_criterio = document.getElementById('id_criterio').value;
        } else {
          p.id_asignacion = document.getElementById('id_asignacion').value;
          p.id_trimestre = document.getElementById('id_trimestre').value;
        }
        return p;
      },
      redirect: '<?= url('/docente/criterios' . ($idAsignacionPre > 0 ? '?id_asignacion=' . $idAsignacionPre . '&id_trimestre=' . $idTrimestrePre : '')) ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
