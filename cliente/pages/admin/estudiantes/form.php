<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($estudiante);
$pageTitle = $esEdicion ? 'Editar Estudiante' : 'Nuevo Estudiante';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Estudiante' : 'Registro de Estudiante' ?>
      </h3>
      <p>Los datos se guardan una sola vez en el padrón institucional (RF-03).</p>
    </div>
    <a href="<?= url('/estudiantes') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-id-card me-2"></i>Datos Personales</h4>
    </div>
    <div class="card-body">
      <form id="formEstudiante" novalidate>
        <input type="hidden" id="id_estudiante" value="<?= $esEdicion ? (int) $estudiante['id_estudiante'] : '' ?>">

        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="codigo_rude" class="form-label">Código RUDE</label>
            <input type="text" class="form-control" id="codigo_rude" maxlength="30"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['codigo_rude'] ?? '') : '' ?>"
                   placeholder="Ej: 12345678">
          </div>
          <div class="col-md-3 mb-3">
            <label for="ci" class="form-label">Cédula de Identidad<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="ci" required maxlength="20"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['ci']) : '' ?>"
                   placeholder="Ej: 9876543">
          </div>
          <div class="col-md-3 mb-3">
            <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento<span class="required-star">*</span></label>
            <input type="date" class="form-control" id="fecha_nacimiento" required
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['fecha_nacimiento']) : '' ?>">
          </div>
          <div class="col-md-3 mb-3">
            <label for="genero" class="form-label">Género<span class="required-star">*</span></label>
            <select id="genero" class="form-select" required>
              <option value="">Seleccione...</option>
              <option value="M" <?= $esEdicion && $estudiante['genero'] === 'M' ? 'selected' : '' ?>>Masculino</option>
              <option value="F" <?= $esEdicion && $estudiante['genero'] === 'F' ? 'selected' : '' ?>>Femenino</option>
              <option value="OTRO" <?= $esEdicion && $estudiante['genero'] === 'OTRO' ? 'selected' : '' ?>>Otro</option>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="nombres" class="form-label">Nombres<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="nombres" required maxlength="100"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['nombres']) : '' ?>"
                   placeholder="Ej: Juan Carlos">
          </div>
          <div class="col-md-4 mb-3">
            <label for="apellido_paterno" class="form-label">Apellido Paterno<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="apellido_paterno" required maxlength="60"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['apellido_paterno']) : '' ?>"
                   placeholder="Ej: Pérez">
          </div>
          <div class="col-md-4 mb-3">
            <label for="apellido_materno" class="form-label">Apellido Materno</label>
            <input type="text" class="form-control" id="apellido_materno" maxlength="60"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['apellido_materno'] ?? '') : '' ?>"
                   placeholder="Ej: López">
          </div>
        </div>

        <div class="row">
          <div class="col-md-5 mb-3">
            <label for="direccion" class="form-label">Dirección</label>
            <input type="text" class="form-control" id="direccion" maxlength="255"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['direccion'] ?? '') : '' ?>"
                   placeholder="Ej: Av. Principal N° 123">
          </div>
          <div class="col-md-3 mb-3">
            <label for="telefono_emergencia" class="form-label">Teléfono de Emergencia</label>
            <input type="text" class="form-control" id="telefono_emergencia" maxlength="25"
                   value="<?= $esEdicion ? htmlspecialchars($estudiante['telefono_emergencia'] ?? '') : '' ?>"
                   placeholder="Ej: 71234567">
          </div>
          <div class="col-md-4 mb-3">
            <label for="estado" class="form-label">Estado General<span class="required-star">*</span></label>
            <select id="estado" class="form-select" required>
              <?php
              $estadoActual = $esEdicion ? $estudiante['estado'] : 'ACTIVO';
              foreach (['ACTIVO', 'RETIRADO', 'GRADUADO', 'SUSPENDIDO'] as $opcion) {
                  $sel = $estadoActual === $opcion ? ' selected' : '';
                  echo '<option value="' . $opcion . '"' . $sel . '>' . $opcion . '</option>';
              }
              ?>
            </select>
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/estudiantes') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Estudiante' : 'Registrar Estudiante' ?>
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
    var esEdicion = document.getElementById('id_estudiante').value !== '';

    colegioFormulario({
      formId: 'formEstudiante',
      url: esEdicion ? '<?= url('/estudiantes/actualizar') ?>' : '<?= url('/estudiantes/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          codigo_rude: document.getElementById('codigo_rude').value.trim(),
          ci: document.getElementById('ci').value.trim(),
          nombres: document.getElementById('nombres').value.trim(),
          apellido_paterno: document.getElementById('apellido_paterno').value.trim(),
          apellido_materno: document.getElementById('apellido_materno').value.trim(),
          fecha_nacimiento: document.getElementById('fecha_nacimiento').value,
          genero: document.getElementById('genero').value,
          direccion: document.getElementById('direccion').value.trim(),
          telefono_emergencia: document.getElementById('telefono_emergencia').value.trim(),
          estado: document.getElementById('estado').value
        };
        if (esEdicion) p.id_estudiante = document.getElementById('id_estudiante').value;
        return p;
      },
      redirect: '<?= url('/estudiantes') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
