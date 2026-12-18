<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($nivel);
$pageTitle = $esEdicion ? 'Editar Nivel' : 'Nuevo Nivel';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Nivel' : 'Registro de Nivel' ?>
      </h3>
    </div>
    <a href="<?= url('/niveles') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-sitemap me-2"></i>Información del Nivel</h4>
    </div>
    <div class="card-body">
      <form id="formNivel" novalidate>
        <input type="hidden" id="id_nivel" value="<?= $esEdicion ? (int) $nivel['id_nivel'] : '' ?>">

        <div class="row">
          <div class="col-md-8 mb-3">
            <label for="nombre" class="form-label">Nombre del nivel<span class="required-star">*</span></label>
            <input type="text" class="form-control" id="nombre" required maxlength="50"
                   value="<?= $esEdicion ? htmlspecialchars($nivel['nombre']) : '' ?>"
                   placeholder="Ej: Primaria">
            <div class="form-text">Ejemplos: Inicial, Primaria, Secundaria.</div>
          </div>
        </div>

        <div class="btn-group-actions mt-4">
          <a href="<?= url('/niveles') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Nivel' : 'Registrar Nivel' ?>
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
    var esEdicion = document.getElementById('id_nivel').value !== '';

    colegioFormulario({
      formId: 'formNivel',
      url: esEdicion ? '<?= url('/niveles/actualizar') ?>' : '<?= url('/niveles/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = { nombre: document.getElementById('nombre').value.trim() };
        if (esEdicion) p.id_nivel = document.getElementById('id_nivel').value;
        return p;
      },
      redirect: '<?= url('/niveles') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
