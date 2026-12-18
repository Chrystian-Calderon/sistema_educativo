<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($materia);
$pageTitle = $esEdicion ? 'Editar Materia' : 'Nueva Materia';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Materia' : 'Registro de Materia' ?>
      </h3>
    </div>
    <a href="<?= url('/materias') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-book me-2"></i>Información de la Materia</h4>
    </div>
    <div class="card-body">
      <form id="formMateria" novalidate>
        <input type="hidden" id="id_materia" value="<?= $esEdicion ? (int) $materia['id_materia'] : '' ?>">

        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="codigo" class="form-label">Código</label>
            <input type="text" class="form-control" id="codigo" maxlength="20"
                   value="<?= $esEdicion ? htmlspecialchars($materia['codigo'] ?? '') : '' ?>"
                   placeholder="Ej: MAT-101">
          </div>
          <div class="col-md-5 mb-3">
            <label for="nombre" class="form-label">Nombre<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="nombre" required maxlength="100"
                   value="<?= $esEdicion ? htmlspecialchars($materia['nombre']) : '' ?>"
                   placeholder="Ej: Matemáticas">
          </div>
          <div class="col-md-4 mb-3">
            <label for="area" class="form-label">Área académica</label>
            <input type="text" class="form-control" id="area" maxlength="80"
                   value="<?= $esEdicion ? htmlspecialchars($materia['area'] ?? '') : '' ?>"
                   placeholder="Ej: Ciencias Exactas"
                   list="listaAreas">
            <datalist id="listaAreas">
              <option value="Ciencias Exactas">
              <option value="Comunicación y Lenguajes">
              <option value="Ciencias Sociales">
              <option value="Ciencias Naturales">
              <option value="Lenguas Extranjeras">
              <option value="Artes y Cultura">
              <option value="Educación Física">
              <option value="Tecnología">
            </datalist>
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/materias') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Materia' : 'Registrar Materia' ?>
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
    var esEdicion = document.getElementById('id_materia').value !== '';

    colegioFormulario({
      formId: 'formMateria',
      url: esEdicion ? '<?= url('/materias/actualizar') ?>' : '<?= url('/materias/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          codigo: document.getElementById('codigo').value.trim(),
          nombre: document.getElementById('nombre').value.trim(),
          area: document.getElementById('area').value.trim()
        };
        if (esEdicion) p.id_materia = document.getElementById('id_materia').value;
        return p;
      },
      redirect: '<?= url('/materias') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
