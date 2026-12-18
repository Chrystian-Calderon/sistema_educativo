<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($grado);
$pageTitle = $esEdicion ? 'Editar Grado' : 'Nuevo Grado';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Grado' : 'Registro de Grado' ?>
      </h3>
    </div>
    <a href="<?= url('/grados') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-sort-numeric-up me-2"></i>Información del Grado</h4>
    </div>
    <div class="card-body">
      <?php if (empty($niveles)): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle me-2"></i>
          No hay niveles registrados. Primero cree un nivel en
          <a href="<?= url('/niveles/nuevo') ?>">Niveles</a>.
        </div>
      <?php else: ?>
        <form id="formGrado" novalidate>
          <input type="hidden" id="id_grado" value="<?= $esEdicion ? (int) $grado['id_grado'] : '' ?>">

          <div class="row">
            <div class="col-md-5 mb-3">
              <label for="id_nivel" class="form-label">Nivel educativo<span class="required-star">*</span></label>
              <select id="id_nivel" class="form-select" required>
                <option value="">Seleccione un nivel...</option>
                <?php foreach ($niveles as $nv): ?>
                  <?php
                  $sel = $esEdicion && (int) $grado['id_nivel'] === (int) $nv['id_nivel'] ? ' selected' : '';
                  ?>
                  <option value="<?= (int) $nv['id_nivel'] ?>"<?= $sel ?>>
                    <?= htmlspecialchars($nv['nombre']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label for="nombre" class="form-label">Nombre del grado<span class="required-star">*</span></label>
              <input type="text" class="form-control" id="nombre" required maxlength="50"
                     value="<?= $esEdicion ? htmlspecialchars($grado['nombre']) : '' ?>"
                     placeholder="Ej: 1ro de Primaria">
            </div>
            <div class="col-md-3 mb-3">
              <label for="orden" class="form-label">Orden<span class="required-star">*</span></label>
              <input type="number" class="form-control" id="orden" required min="1" max="20"
                     value="<?= $esEdicion ? (int) $grado['orden'] : 1 ?>">
              <div class="form-text">Posición dentro del nivel.</div>
            </div>
          </div>

          <div class="btn-group-actions mt-4">
            <a href="<?= url('/grados') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
            <button type="submit" class="btn btn-primary px-4">
              <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Grado' : 'Registrar Grado' ?>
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
    var esEdicion = document.getElementById('id_grado').value !== '';
    if (!document.getElementById('formGrado')) return;

    colegioFormulario({
      formId: 'formGrado',
      url: esEdicion ? '<?= url('/grados/actualizar') ?>' : '<?= url('/grados/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          id_nivel: document.getElementById('id_nivel').value,
          nombre: document.getElementById('nombre').value.trim(),
          orden: document.getElementById('orden').value
        };
        if (esEdicion) p.id_grado = document.getElementById('id_grado').value;
        return p;
      },
      redirect: '<?= url('/grados') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
