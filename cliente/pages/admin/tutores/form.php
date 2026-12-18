<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($tutor);
$pageTitle = $esEdicion ? 'Editar Tutor' : 'Nuevo Tutor';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Tutor' : 'Registro de Tutor' ?>
      </h3>
      <p>Los vínculos con estudiantes se gestionan desde la ficha del estudiante.</p>
    </div>
    <a href="<?= url('/tutores') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <div class="row">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header">
          <h4 class="mb-0"><i class="fas fa-user-friends me-2"></i>Datos del Tutor</h4>
        </div>
        <div class="card-body">
          <form id="formTutor" novalidate>
            <input type="hidden" id="id_tutor" value="<?= $esEdicion ? (int) $tutor['id_tutor'] : '' ?>">

            <div class="row">
              <div class="col-md-3 mb-3">
                <label for="ci" class="form-label">CI<span class="required-star">*</span></label>
                <input type="text" class="form-control" id="ci" required maxlength="20"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['ci']) : '' ?>"
                       placeholder="Ej: 1234567">
              </div>
              <div class="col-md-5 mb-3">
                <label for="nombres" class="form-label">Nombres<span class="required-star">*</span></label>
                <input type="text" class="form-control" id="nombres" required maxlength="100"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['nombres']) : '' ?>"
                       placeholder="Ej: María Elena">
              </div>
              <div class="col-md-4 mb-3">
                <label for="apellido_paterno" class="form-label">Apellido Paterno<span class="required-star">*</span></label>
                <input type="text" class="form-control" id="apellido_paterno" required maxlength="60"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['apellido_paterno']) : '' ?>"
                       placeholder="Ej: Mamani">
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="apellido_materno" class="form-label">Apellido Materno</label>
                <input type="text" class="form-control" id="apellido_materno" maxlength="60"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['apellido_materno'] ?? '') : '' ?>"
                       placeholder="Ej: Quispe">
              </div>
              <div class="col-md-4 mb-3">
                <label for="telefono_principal" class="form-label">Teléfono Principal<span class="required-star">*</span></label>
                <input type="text" class="form-control" id="telefono_principal" required maxlength="25"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['telefono_principal']) : '' ?>"
                       placeholder="Ej: 71234567">
              </div>
              <div class="col-md-4 mb-3">
                <label for="telefono_secundario" class="form-label">Teléfono Secundario</label>
                <input type="text" class="form-control" id="telefono_secundario" maxlength="25"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['telefono_secundario'] ?? '') : '' ?>"
                       placeholder="Ej: 72345678">
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="correo" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" id="correo" maxlength="120"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['correo'] ?? '') : '' ?>"
                       placeholder="Ej: tutor@correo.com">
              </div>
              <div class="col-md-4 mb-3">
                <label for="ocupacion" class="form-label">Ocupación</label>
                <input type="text" class="form-control" id="ocupacion" maxlength="100"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['ocupacion'] ?? '') : '' ?>"
                       placeholder="Ej: Comerciante">
              </div>
              <div class="col-md-4 mb-3">
                <label for="direccion" class="form-label">Dirección</label>
                <input type="text" class="form-control" id="direccion" maxlength="255"
                       value="<?= $esEdicion ? htmlspecialchars($tutor['direccion'] ?? '') : '' ?>"
                       placeholder="Ej: Av. Principal N° 456">
              </div>
            </div>

            <div class="btn-group-actions mt-4">
              <a href="<?= url('/tutores') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
              <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Tutor' : 'Registrar Tutor' ?>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <?php if ($esEdicion): ?>
      <div class="col-lg-4">
        <div class="card">
          <div class="card-header">
            <h4 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Estudiantes vinculados</h4>
          </div>
          <div class="card-body">
            <?php if (empty($estudiantesVinculados)): ?>
              <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                Sin estudiantes vinculados. Vincule desde la ficha del estudiante.
              </div>
            <?php else: ?>
              <ul class="list-group list-group-flush">
                <?php foreach ($estudiantesVinculados as $ev): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div>
                      <a href="<?= url('/estudiantes/detalle?id=' . (int) $ev['id_estudiante']) ?>" class="fw-semibold text-decoration-none">
                        <?= htmlspecialchars($ev['apellido_paterno'] . ' ' . ($ev['apellido_materno'] ?? '') . ', ' . $ev['nombres']) ?>
                      </a>
                      <div class="small text-muted">CI <?= htmlspecialchars($ev['ci']) ?> · <?= htmlspecialchars($ev['parentesco']) ?></div>
                    </div>
                    <?php if ($ev['es_contacto_principal']): ?>
                      <span class="badge bg-success">Principal</span>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var esEdicion = document.getElementById('id_tutor').value !== '';

    colegioFormulario({
      formId: 'formTutor',
      url: esEdicion ? '<?= url('/tutores/actualizar') ?>' : '<?= url('/tutores/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          ci: document.getElementById('ci').value.trim(),
          nombres: document.getElementById('nombres').value.trim(),
          apellido_paterno: document.getElementById('apellido_paterno').value.trim(),
          apellido_materno: document.getElementById('apellido_materno').value.trim(),
          telefono_principal: document.getElementById('telefono_principal').value.trim(),
          telefono_secundario: document.getElementById('telefono_secundario').value.trim(),
          correo: document.getElementById('correo').value.trim(),
          ocupacion: document.getElementById('ocupacion').value.trim(),
          direccion: document.getElementById('direccion').value.trim()
        };
        if (esEdicion) p.id_tutor = document.getElementById('id_tutor').value;
        return p;
      },
      redirect: '<?= url('/tutores') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
