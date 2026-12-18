<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$nombreCompleto = trim($estudiante['apellido_paterno'] . ' ' . ($estudiante['apellido_materno'] ?? '') . ', ' . $estudiante['nombres']);
$pageTitle = 'Estudiante: ' . $nombreCompleto;
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
$parentescos = ['PADRE', 'MADRE', 'ABUELO_A', 'TIO_A', 'APODERADO_LEGAL', 'OTRO'];
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-user-graduate me-2"></i><?= htmlspecialchars($nombreCompleto) ?></h3>
      <p>
        RUDE: <strong><?= htmlspecialchars($estudiante['codigo_rude'] ?? '—') ?></strong> ·
        CI: <strong><?= htmlspecialchars($estudiante['ci']) ?></strong> ·
        <span class="badge badge-estudiante-<?= $estudiante['estado'] ?>"><?= $estudiante['estado'] ?></span>
      </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= url('/estudiantes/editar?id=' . (int) $estudiante['id_estudiante']) ?>" class="btn btn-outline-primary">
        <i class="fas fa-edit me-2"></i>Editar
      </a>
      <a href="<?= url('/matriculas/nuevo?estudiante=' . (int) $estudiante['id_estudiante']) ?>" class="btn btn-success">
        <i class="fas fa-clipboard-list me-2"></i>Nueva Matrícula
      </a>
      <a href="<?= url('/estudiantes') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Volver
      </a>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body">
        <div class="detalle-label">Fecha de nacimiento</div>
        <div class="detalle-valor"><?= htmlspecialchars($estudiante['fecha_nacimiento']) ?></div>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body">
        <div class="detalle-label">Género</div>
        <div class="detalle-valor"><?= $estudiante['genero'] === 'M' ? 'Masculino' : ($estudiante['genero'] === 'F' ? 'Femenino' : 'Otro') ?></div>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body">
        <div class="detalle-label">Teléfono de emergencia</div>
        <div class="detalle-valor"><?= htmlspecialchars($estudiante['telefono_emergencia'] ?? '—') ?></div>
      </div></div>
    </div>
    <div class="col-md-3 mb-3">
      <div class="card h-100"><div class="card-body">
        <div class="detalle-label">Dirección</div>
        <div class="detalle-valor"><?= htmlspecialchars($estudiante['direccion'] ?? '—') ?></div>
      </div></div>
    </div>
  </div>

  <!-- Tutores -->
  <div class="card mb-4">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-user-friends me-2"></i>Padres / Tutores (RF-04)</h4>
    </div>
    <div class="card-body">
      <?php if (empty($tutoresVinculados)): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle me-2"></i>
          Este estudiante no tiene tutores vinculados.
        </div>
      <?php else: ?>
        <div class="table-responsive mb-4">
          <table class="table table-hover table-bordered align-middle text-center">
            <thead>
              <tr>
                <th>CI</th>
                <th>Nombre</th>
                <th>Parentesco</th>
                <th>Contacto Principal</th>
                <th>Vive con el estudiante</th>
                <th>Teléfono</th>
                <th width="120">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($tutoresVinculados as $t): ?>
                <tr>
                  <td><?= htmlspecialchars($t['ci']) ?></td>
                  <td class="text-start fw-semibold">
                    <?= htmlspecialchars($t['apellido_paterno'] . ' ' . ($t['apellido_materno'] ?? '') . ', ' . $t['nombres']) ?>
                  </td>
                  <td><span class="badge bg-secondary"><?= htmlspecialchars($t['parentesco']) ?></span></td>
                  <td>
                    <?php if ($t['es_contacto_principal']): ?>
                      <span class="badge bg-success"><i class="fas fa-check me-1"></i>Sí</span>
                    <?php else: ?>
                      <span class="badge bg-light text-muted">No</span>
                    <?php endif; ?>
                  </td>
                  <td><?= $t['vive_con_estudiante'] ? 'Sí' : 'No' ?></td>
                  <td><?= htmlspecialchars($t['telefono_principal']) ?></td>
                  <td>
                    <a href="<?= url('/tutores/editar?id=' . (int) $t['id_tutor']) ?>"
                       class="btn btn-sm btn-outline-primary" title="Editar tutor">
                      <i class="fas fa-edit"></i>
                    </a>
                    <button class="btn btn-sm btn-outline-danger btn-desvincular"
                            data-tutor="<?= (int) $t['id_tutor'] ?>"
                            data-nombre="<?= htmlspecialchars($t['apellido_paterno'] . ' ' . $t['nombres'], ENT_QUOTES) ?>"
                            title="Desvincular">
                      <i class="fas fa-unlink"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <?php if (!empty($tutoresDisponibles)): ?>
        <div class="section-title"><i class="fas fa-link"></i>Vincular otro tutor</div>
        <form id="formVincular" class="row g-3 align-items-end" novalidate>
          <div class="col-md-5">
            <label for="id_tutor" class="form-label">Tutor</label>
            <select id="id_tutor" class="form-select" required>
              <option value="">Seleccione un tutor...</option>
              <?php foreach ($tutoresDisponibles as $t): ?>
                <option value="<?= (int) $t['id_tutor'] ?>">
                  <?= htmlspecialchars($t['apellido_paterno'] . ' ' . ($t['apellido_materno'] ?? '') . ', ' . $t['nombres'] . ' — CI ' . $t['ci']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">¿No lo encuentra? <a href="<?= url('/tutores/nuevo') ?>">Regístrelo aquí</a>.</div>
          </div>
          <div class="col-md-3">
            <label for="parentesco" class="form-label">Parentesco</label>
            <select id="parentesco" class="form-select" required>
              <?php foreach ($parentescos as $p): ?>
                <option value="<?= $p ?>"><?= $p ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="es_contacto_principal" checked>
              <label class="form-check-label" for="es_contacto_principal">Contacto principal</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="vive_con_estudiante" checked>
              <label class="form-check-label" for="vive_con_estudiante">Vive con el est.</label>
            </div>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fas fa-link me-1"></i>Vincular
            </button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-info mb-0">
          <i class="fas fa-info-circle me-2"></i>
          No hay tutores sin vincular.
          <a href="<?= url('/tutores/nuevo') ?>">Registrar un tutor</a>.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Historial académico -->
  <div class="card">
    <div class="card-header">
      <h4 class="mb-0"><i class="fas fa-history me-2"></i>Historial de Matrículas (RNF-04)</h4>
    </div>
    <div class="card-body">
      <?php if (empty($historial)): ?>
        <div class="alert alert-info mb-0">
          <i class="fas fa-info-circle me-2"></i>
          Sin matrículas registradas.
          <a href="<?= url('/matriculas/nuevo?estudiante=' . (int) $estudiante['id_estudiante']) ?>">Inscribir ahora</a>.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle text-center">
            <thead>
              <tr>
                <th>Gestión</th>
                <th>Nivel / Grado</th>
                <th>Paralelo</th>
                <th>Turno</th>
                <th>Ingreso</th>
                <th>Fecha</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($historial as $h): ?>
                <tr>
                  <td class="fw-bold"><?= (int) $h['anio'] ?></td>
                  <td class="text-start">
                    <span class="badge bg-secondary"><?= htmlspecialchars($h['nombre_nivel']) ?></span>
                    <?= htmlspecialchars($h['nombre_grado']) ?>
                  </td>
                  <td><span class="badge bg-primary"><?= $h['paralelo'] ?></span></td>
                  <td><?= htmlspecialchars($turnos[$h['turno']] ?? $h['turno']) ?></td>
                  <td><span class="badge badge-tipo-ingreso-<?= $h['tipo_ingreso'] ?>"><?= $h['tipo_ingreso'] ?></span></td>
                  <td><?= htmlspecialchars($h['fecha_matricula']) ?></td>
                  <td><span class="badge badge-matricula-<?= $h['estado_matricula'] ?>"><?= $h['estado_matricula'] ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="alert alert-secondary mb-0">
          <i class="fas fa-lock me-2"></i>
          Las matrículas de gestiones anteriores son históricas y nunca se sobrescriben.
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var idEstudiante = <?= (int) $estudiante['id_estudiante'] ?>;

    var formVincular = document.getElementById('formVincular');
    if (formVincular) {
      formVincular.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!formVincular.checkValidity()) { formVincular.reportValidity(); return; }
        try {
          var result = await colegioEnviar('<?= url('/estudiantes/vincular-tutor') ?>', 'POST', {
            id_estudiante: idEstudiante,
            id_tutor: document.getElementById('id_tutor').value,
            parentesco: document.getElementById('parentesco').value,
            es_contacto_principal: document.getElementById('es_contacto_principal').checked,
            vive_con_estudiante: document.getElementById('vive_con_estudiante').checked
          });
          colegioToast(result.message, result.success ? 'success' : 'error');
          if (result.success) setTimeout(function () { window.location.reload(); }, 700);
        } catch (err) {
          console.error(err);
          colegioToast('Error al vincular el tutor.', 'error');
        }
      });
    }

    document.querySelectorAll('.btn-desvincular').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        var idTutor = this.getAttribute('data-tutor');
        var nombre = this.getAttribute('data-nombre');
        if (!confirm('¿Desvincular al tutor "' + nombre + '" de este estudiante?')) return;
        try {
          var result = await colegioEnviar('<?= url('/estudiantes/desvincular-tutor') ?>', 'DELETE', {
            id_estudiante: idEstudiante,
            id_tutor: idTutor
          });
          colegioToast(result.message, result.success ? 'success' : 'error');
          if (result.success) setTimeout(function () { window.location.reload(); }, 700);
        } catch (err) {
          console.error(err);
          colegioToast('Error al desvincular el tutor.', 'error');
        }
      });
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
