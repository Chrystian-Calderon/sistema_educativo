<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($gestion);
$pageTitle = $esEdicion ? 'Editar Gestión' : 'Nueva Gestión';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
$anioSugerido = (int) (date('Y')) + (date('n') >= 8 ? 1 : 0);
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Gestión' : 'Nueva Gestión Escolar' ?>
      </h3>
      <?php if (!$esEdicion): ?>
        <p>Al crear la gestión se generarán automáticamente sus tres trimestres (RF-01).</p>
      <?php endif; ?>
    </div>
    <a href="<?= url('/gestiones') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-calendar me-2"></i>Información de la Gestión</h4>
    </div>
    <div class="card-body">
      <form id="formGestion" novalidate>
        <input type="hidden" id="id_gestion" value="<?= $esEdicion ? (int) $gestion['id_gestion'] : '' ?>">

        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="anio" class="form-label">Año<span class="required-star">*</span></label>
            <input type="number" class="form-control" id="anio" required min="1990" max="2100"
                   value="<?= $esEdicion ? (int) $gestion['anio'] : $anioSugerido ?>"
                   placeholder="Ej: 2026">
          </div>
          <div class="col-md-3 mb-3">
            <label for="fecha_inicio" class="form-label">Fecha de inicio<span class="required-star">*</span></label>
            <input type="date" class="form-control" id="fecha_inicio" required
                   value="<?= $esEdicion ? htmlspecialchars($gestion['fecha_inicio']) : '' ?>">
          </div>
          <div class="col-md-3 mb-3">
            <label for="fecha_fin" class="form-label">Fecha de fin<span class="required-star">*</span></label>
            <input type="date" class="form-control" id="fecha_fin" required
                   value="<?= $esEdicion ? htmlspecialchars($gestion['fecha_fin']) : '' ?>">
          </div>
          <div class="col-md-3 mb-3">
            <label for="estado" class="form-label">Estado<span class="required-star">*</span></label>
            <select id="estado" class="form-select" required>
              <?php
              $estadoActual = $esEdicion ? $gestion['estado'] : 'PLANIFICACION';
              foreach (['PLANIFICACION', 'ACTIVA', 'CERRADA'] as $opcion) {
                  $sel = $estadoActual === $opcion ? ' selected' : '';
                  echo '<option value="' . $opcion . '"' . $sel . '>' . $opcion . '</option>';
              }
              ?>
            </select>
            <div class="form-text">Solo puede haber una gestión ACTIVA.</div>
          </div>
        </div>

        <?php if (!$esEdicion): ?>
          <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            Se crearán <strong>3 trimestres</strong> (Primer, Segundo y Tercer Trimestre) repartidos
            equitativamente entre las fechas indicadas, todos en estado <strong>ABIERTO</strong>.
          </div>
        <?php endif; ?>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/gestiones') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Gestión' : 'Crear Gestión' ?>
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
    var esEdicion = document.getElementById('id_gestion').value !== '';

    colegioFormulario({
      formId: 'formGestion',
      url: esEdicion ? '<?= url('/gestiones/actualizar') ?>' : '<?= url('/gestiones/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          anio: document.getElementById('anio').value,
          fecha_inicio: document.getElementById('fecha_inicio').value,
          fecha_fin: document.getElementById('fecha_fin').value,
          estado: document.getElementById('estado').value
        };
        if (esEdicion) p.id_gestion = document.getElementById('id_gestion').value;
        return p;
      },
      redirect: '<?= url('/gestiones') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
