<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($curso);
$pageTitle = $esEdicion ? 'Editar Curso Paralelo' : 'Abrir Curso Paralelo';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Curso Paralelo' : 'Apertura de Curso Paralelo' ?>
      </h3>
      <p>Paralelo (A–D), turno y cupo máximo por grado y gestión (RF-02).</p>
    </div>
    <a href="<?= url('/cursos') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-chalkboard me-2"></i>Información del Curso</h4>
    </div>
    <div class="card-body">
      <?php if (empty($gestiones) || empty($grados)): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle me-2"></i>
          Se necesita al menos una <a href="<?= url('/gestiones/nuevo') ?>">gestión</a> y un
          <a href="<?= url('/grados/nuevo') ?>">grado</a> registrados para aperturar cursos.
        </div>
      <?php else: ?>
        <form id="formCurso" novalidate>
          <input type="hidden" id="id_curso_paralelo" value="<?= $esEdicion ? (int) $curso['id_curso_paralelo'] : '' ?>">

          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="id_gestion" class="form-label">Gestión<span class="required-star">*</span></label>
              <select id="id_gestion" class="form-select" <?= $esEdicion ? 'disabled' : 'required' ?>>
                <option value="">Seleccione una gestión...</option>
                <?php foreach ($gestiones as $g): ?>
                  <?php
                  $pre = (int) ($gestionPre ?? 0);
                  $sel = '';
                  if ($esEdicion && (int) $curso['id_gestion'] === (int) $g['id_gestion']) {
                      $sel = ' selected';
                  } elseif (!$esEdicion && $pre > 0 && $pre === (int) $g['id_gestion']) {
                      $sel = ' selected';
                  }
                  ?>
                  <option value="<?= (int) $g['id_gestion'] ?>"<?= $sel ?>>
                    <?= (int) $g['anio'] ?> (<?= $g['estado'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="form-text">La gestión no se modifica al editar.</div>
            </div>
            <div class="col-md-5 mb-3">
              <label for="id_grado" class="form-label">Grado<span class="required-star">*</span></label>
              <select id="id_grado" class="form-select" required>
                <option value="">Seleccione un grado...</option>
                <?php foreach ($grados as $gr): ?>
                  <?php $sel = $esEdicion && (int) $curso['id_grado'] === (int) $gr['id_grado'] ? ' selected' : ''; ?>
                  <option value="<?= (int) $gr['id_grado'] ?>"<?= $sel ?>>
                    <?= htmlspecialchars($gr['nombre_nivel'] . ' — ' . $gr['nombre']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3 mb-3">
              <label for="paralelo" class="form-label">Paralelo<span class="required-star">*</span></label>
              <select id="paralelo" class="form-select" required>
                <?php foreach (['A', 'B', 'C', 'D'] as $p): ?>
                  <?php $sel = $esEdicion && $curso['paralelo'] === $p ? ' selected' : ''; ?>
                  <option value="<?= $p ?>"<?= $sel ?>><?= $p ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="turno" class="form-label">Turno<span class="required-star">*</span></label>
              <select id="turno" class="form-select" required>
                <option value="MANANA" <?= $esEdicion && $curso['turno'] === 'MANANA' ? 'selected' : '' ?>>Mañana</option>
                <option value="TARDE" <?= $esEdicion && $curso['turno'] === 'TARDE' ? 'selected' : '' ?>>Tarde</option>
                <option value="NOCHE" <?= $esEdicion && $curso['turno'] === 'NOCHE' ? 'selected' : '' ?>>Noche</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label for="cupo_maximo" class="form-label">Cupo máximo<span class="required-star">*</span></label>
              <input type="number" class="form-control" id="cupo_maximo" required min="1" max="200"
                     value="<?= $esEdicion ? (int) $curso['cupo_maximo'] : 35 ?>">
              <div class="form-text">Máximo de estudiantes en el paralelo.</div>
            </div>
          </div>

          <div class="btn-group-actions mt-4">
            <a href="<?= url('/cursos') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
            <button type="submit" class="btn btn-primary px-4">
              <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Curso' : 'Aperturar Curso' ?>
            </button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var esEdicion = document.getElementById('id_curso_paralelo').value !== '';
    if (!document.getElementById('formCurso')) return;

    colegioFormulario({
      formId: 'formCurso',
      url: esEdicion ? '<?= url('/cursos/actualizar') ?>' : '<?= url('/cursos/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          id_grado: document.getElementById('id_grado').value,
          paralelo: document.getElementById('paralelo').value,
          turno: document.getElementById('turno').value,
          cupo_maximo: document.getElementById('cupo_maximo').value
        };
        if (esEdicion) {
          p.id_curso_paralelo = document.getElementById('id_curso_paralelo').value;
        } else {
          p.id_gestion = document.getElementById('id_gestion').value;
        }
        return p;
      },
      redirect: '<?= url('/cursos') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
