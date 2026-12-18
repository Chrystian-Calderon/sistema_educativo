<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($docente);
$pageTitle = $esEdicion ? 'Editar Docente' : 'Nuevo Docente';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Docente' : 'Registro de Docente' ?>
      </h3>
    </div>
    <a href="<?= url('/docentes') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-user-tie me-2"></i>Datos del Docente</h4>
    </div>
    <div class="card-body">
      <form id="formDocente" novalidate>
        <input type="hidden" id="id_docente" value="<?= $esEdicion ? (int) $docente['id_docente'] : '' ?>">

        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="ci" class="form-label">CI<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="ci" required maxlength="20"
                   value="<?= $esEdicion ? htmlspecialchars($docente['ci']) : '' ?>"
                   placeholder="Ej: 1234567">
          </div>
          <div class="col-md-5 mb-3">
            <label for="nombres" class="form-label">Nombres<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="nombres" required maxlength="100"
                   value="<?= $esEdicion ? htmlspecialchars($docente['nombres']) : '' ?>"
                   placeholder="Ej: Carlos Alberto">
          </div>
          <div class="col-md-4 mb-3">
            <label for="apellido_paterno" class="form-label">Apellido Paterno<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="apellido_paterno" required maxlength="60"
                   value="<?= $esEdicion ? htmlspecialchars($docente['apellido_paterno']) : '' ?>"
                   placeholder="Ej: Rojas">
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="apellido_materno" class="form-label">Apellido Materno</label>
            <input type="text" class="form-control" id="apellido_materno" maxlength="60"
                   value="<?= $esEdicion ? htmlspecialchars($docente['apellido_materno'] ?? '') : '' ?>"
                   placeholder="Ej: Gutiérrez">
          </div>
          <div class="col-md-4 mb-3">
            <label for="especialidad" class="form-label">Especialidad</label>
            <input type="text" class="form-control" id="especialidad" maxlength="100"
                   value="<?= $esEdicion ? htmlspecialchars($docente['especialidad'] ?? '') : '' ?>"
                   placeholder="Ej: Matemáticas">
          </div>
          <div class="col-md-4 mb-3">
            <label for="fecha_contratacion" class="form-label">Fecha de Contratación</label>
            <input type="date" class="form-control" id="fecha_contratacion"
                   value="<?= $esEdicion ? htmlspecialchars($docente['fecha_contratacion'] ?? '') : '' ?>">
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="telefono" class="form-label">Teléfono<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="telefono" required maxlength="25"
                   value="<?= $esEdicion ? htmlspecialchars($docente['telefono']) : '' ?>"
                   placeholder="Ej: 71234567">
          </div>
          <div class="col-md-4 mb-3">
            <label for="correo" class="form-label">Correo</label>
            <input type="email" class="form-control" id="correo" maxlength="120"
                   value="<?= $esEdicion ? htmlspecialchars($docente['correo'] ?? '') : '' ?>"
                   placeholder="Ej: docente@colegio.edu.bo">
          </div>
          <div class="col-md-4 mb-3">
            <label for="estado" class="form-label">Estado<span class="required-star">*</span></label>
            <select id="estado" class="form-select" required>
              <option value="ACTIVO" <?= $esEdicion && $docente['estado'] === 'ACTIVO' ? 'selected' : '' ?>>ACTIVO</option>
              <option value="INACTIVO" <?= $esEdicion && $docente['estado'] === 'INACTIVO' ? 'selected' : '' ?>>INACTIVO</option>
            </select>
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/docentes') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Docente' : 'Registrar Docente' ?>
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
    var esEdicion = document.getElementById('id_docente').value !== '';

    colegioFormulario({
      formId: 'formDocente',
      url: esEdicion ? '<?= url('/docentes/actualizar') ?>' : '<?= url('/docentes/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          ci: document.getElementById('ci').value.trim(),
          nombres: document.getElementById('nombres').value.trim(),
          apellido_paterno: document.getElementById('apellido_paterno').value.trim(),
          apellido_materno: document.getElementById('apellido_materno').value.trim(),
          especialidad: document.getElementById('especialidad').value.trim(),
          telefono: document.getElementById('telefono').value.trim(),
          correo: document.getElementById('correo').value.trim(),
          estado: document.getElementById('estado').value,
          fecha_contratacion: document.getElementById('fecha_contratacion').value
        };
        if (esEdicion) p.id_docente = document.getElementById('id_docente').value;
        return p;
      },
      redirect: '<?= url('/docentes') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
