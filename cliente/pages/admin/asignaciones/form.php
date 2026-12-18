<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($asignacion);
$pageTitle = $esEdicion ? 'Editar Asignación' : 'Nueva Asignación';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Asignación' : 'Nueva Asignación' ?>
      </h3>
      <p>La materia no puede repetirse en el mismo paralelo (RNF-02).</p>
    </div>
    <a href="<?= url('/asignaciones') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-tasks me-2"></i>Datos de la Asignación</h4>
    </div>
    <div class="card-body">
      <form id="formAsignacion" novalidate>
        <input type="hidden" id="id_asignacion" value="<?= $esEdicion ? (int) $asignacion['id_asignacion'] : '' ?>">

        <div class="row">
          <div class="col-md-5 mb-3">
            <label for="id_curso_paralelo" class="form-label">Curso-Paralelo<span class="required-star">*</span></label>
            <select id="id_curso_paralelo" class="form-select" required <?= $esEdicion ? 'disabled' : '' ?>>
              <option value="">Seleccione un curso...</option>
              <?php foreach ($cursos as $c): ?>
                <?php
                $sel = '';
                if ($esEdicion && (int) $asignacion['id_curso_paralelo'] === (int) $c['id_curso_paralelo']) {
                    $sel = ' selected';
                } elseif (!$esEdicion && $cursoPre > 0 && $cursoPre === (int) $c['id_curso_paralelo']) {
                    $sel = ' selected';
                }
                ?>
                <option value="<?= (int) $c['id_curso_paralelo'] ?>"<?= $sel ?>>
                  <?= htmlspecialchars($c['anio'] . ' · ' . $c['nombre_nivel'] . ' ' . $c['nombre_grado'] . ' — Paralelo ' . $c['paralelo'] . ' (' . ($turnos[$c['turno']] ?? $c['turno']) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($esEdicion): ?>
              <div class="form-text">El curso-paralelo no se modifica al editar.</div>
            <?php endif; ?>
          </div>
          <div class="col-md-4 mb-3">
            <label for="id_materia" class="form-label">Materia<span class="required-star">*</span></label>
            <select id="id_materia" class="form-select" required>
              <option value="">Seleccione una materia...</option>
              <?php foreach ($materias as $m): ?>
                <?php $sel = $esEdicion && (int) $asignacion['id_materia'] === (int) $m['id_materia'] ? ' selected' : ''; ?>
                <option value="<?= (int) $m['id_materia'] ?>"<?= $sel ?>>
                  <?= htmlspecialchars($m['nombre'] . (!empty($m['codigo']) ? ' (' . $m['codigo'] . ')' : '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label for="horas_semanales" class="form-label">Horas semanales<span class="required-star">*</span></label>
            <input type="number" class="form-control" id="horas_semanales" required min="1" max="40"
                   value="<?= $esEdicion ? (int) $asignacion['horas_semanales'] : 2 ?>">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="id_docente" class="form-label">Docente Titular<span class="required-star">*</span></label>
            <select id="id_docente" class="form-select" required>
              <option value="">Seleccione un docente...</option>
              <?php foreach ($docentes as $d): ?>
                <?php
                $sel = $esEdicion && (int) $asignacion['id_docente'] === (int) $d['id_docente'] ? ' selected' : '';
                $sufijo = $d['estado'] !== 'ACTIVO' ? ' [INACTIVO]' : '';
                ?>
                <option value="<?= (int) $d['id_docente'] ?>"<?= $sel ?>>
                  <?= htmlspecialchars($d['apellido_paterno'] . ' ' . ($d['apellido_materno'] ?? '') . ', ' . $d['nombres'] . $sufijo) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Solo se muestran docentes registrados (preferentemente ACTIVOS).</div>
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/asignaciones') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Asignación' : 'Registrar Asignación' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var esEdicion = document.getElementById('id_asignacion').value !== '';

    colegioFormulario({
      formId: 'formAsignacion',
      url: esEdicion ? '<?= url('/asignaciones/actualizar') ?>' : '<?= url('/asignaciones/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          id_materia: document.getElementById('id_materia').value,
          id_docente: document.getElementById('id_docente').value,
          horas_semanales: document.getElementById('horas_semanales').value
        };
        if (esEdicion) {
          p.id_asignacion = document.getElementById('id_asignacion').value;
        } else {
          p.id_curso_paralelo = document.getElementById('id_curso_paralelo').value;
        }
        return p;
      },
      redirect: '<?= url('/asignaciones') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
