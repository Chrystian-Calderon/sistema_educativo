<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN', 'SECRETARIA']);

$esEdicion = !empty($matricula);
$pageTitle = $esEdicion ? 'Editar Matrícula' : 'Nueva Matrícula';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$turnos = ['MANANA' => 'Mañana', 'TARDE' => 'Tarde', 'NOCHE' => 'Noche'];
$nombreEstudiante = '';
if ($estudiantePre !== null) {
    $nombreEstudiante = trim($estudiantePre['apellido_paterno'] . ' ' . ($estudiantePre['apellido_materno'] ?? '') . ', ' . $estudiantePre['nombres']);
}
$tipoInicial = $esEdicion ? $matricula['tipo_ingreso'] : ($tipoSugerido ?? 'NUEVO');
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3>
        <i class="fas fa-<?= $esEdicion ? 'edit' : 'plus' ?> me-2"></i>
        <?= $esEdicion ? 'Editar Matrícula' : 'Nueva Matrícula' ?>
      </h3>
      <p>Clasifique el ingreso: NUEVO, ANTIGUO (reinscripción) o TRASLADO (RF-05).</p>
    </div>
    <a href="<?= url('/matriculas') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
  </div>

  <?php if (!$esEdicion && empty($gestionActiva)): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-triangle me-2"></i>
      No hay ninguna gestión con estado <strong>ACTIVA</strong>.
      <a href="<?= url('/gestiones/nuevo') ?>">Cree o active una gestión</a> antes de matricular.
    </div>
  <?php elseif (!$esEdicion && empty($cursos)): ?>
    <div class="alert alert-warning">
      <i class="fas fa-exclamation-triangle me-2"></i>
      La gestión <?= (int) $gestionActiva['anio'] ?> no tiene cursos paralelos aperturados.
      <a href="<?= url('/cursos/nuevo?gestion=' . (int) $gestionActiva['id_gestion']) ?>">Aperture cursos</a> primero.
    </div>
  <?php else: ?>
    <div class="card">
      <div class="card-header">
        <h4 class="mb-0"><i class="fas fa-clipboard-list me-2"></i> Datos de la Matrícula</h4>
      </div>
      <div class="card-body">
        <form id="formMatricula" novalidate>
          <input type="hidden" id="id_matricula" value="<?= $esEdicion ? (int) $matricula['id_matricula'] : '' ?>">

          <!-- Estudiante -->
          <div class="row">
            <div class="col-md-8 mb-3">
              <label for="buscadorEstudiante" class="form-label">
                Estudiante<span class="required-star">*</span>
              </label>
              <?php if ($esEdicion || $nombreEstudiante !== ''): ?>
                <input type="text" class="form-control" id="buscadorEstudiante"
                       value="<?= htmlspecialchars($nombreEstudiante) ?>"
                       <?= $esEdicion ? 'readonly' : '' ?>
                       placeholder="Buscar por apellido, CI o RUDE...">
                <input type="hidden" id="id_estudiante" value="<?= $esEdicion ? (int) $matricula['id_estudiante'] : (int) ($estudiantePre['id_estudiante'] ?? 0) ?>">
              <?php else: ?>
                <input type="text" class="form-control" id="buscadorEstudiante"
                       placeholder="Escriba apellido, CI o RUDE para buscar..."
                       autocomplete="off" required>
                <input type="hidden" id="id_estudiante" value="">
                <div class="dropdown" id="resultadosEstudiantes" style="display:none;">
                  <div class="list-group position-absolute w-100 shadow" style="z-index: 1000; max-height: 260px; overflow-y: auto;" id="listaResultados"></div>
                </div>
                <div class="form-text">
                  ¿Estudiante nuevo?
                  <a href="<?= url('/estudiantes/nuevo') ?>" target="_blank">Regístrelo en el padrón</a>
                  y vuelva a esta pantalla.
                </div>
              <?php endif; ?>
            </div>
            <div class="col-md-4 mb-3">
              <label for="fecha_matricula" class="form-label">Fecha de Matrícula<span class="required-star">*</span></label>
              <input type="date" class="form-control" id="fecha_matricula" required
                     value="<?= $esEdicion ? htmlspecialchars($matricula['fecha_matricula']) : date('Y-m-d') ?>">
            </div>
          </div>

          <!-- Curso -->
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="id_curso_paralelo" class="form-label">Curso-Paralelo<span class="required-star">*</span></label>
              <select id="id_curso_paralelo" class="form-select" required>
                <?php if ($esEdicion): ?>
                  <?php foreach ($cursos as $c): ?>
                    <?php
                    $sel = (int) $c['id_curso_paralelo'] === (int) $matricula['id_curso_paralelo'] ? ' selected' : '';
                    ?>
                    <option value="<?= (int) $c['id_curso_paralelo'] ?>"<?= $sel ?>>
                      <?= htmlspecialchars($c['nombre_nivel'] . ' ' . $c['nombre_grado'] . ' — Paralelo ' . $c['paralelo']) ?>
                    </option>
                  <?php endforeach; ?>
                <?php else: ?>
                  <option value="">Seleccione un curso...</option>
                  <?php foreach ($cursos as $c): ?>
                    <option value="<?= (int) $c['id_curso_paralelo'] ?>"
                            data-matriculados="<?= (int) $c['matriculados'] ?>"
                            data-cupo="<?= (int) $c['cupo_maximo'] ?>">
                      <?= htmlspecialchars($c['nombre_nivel'] . ' ' . $c['nombre_grado'] . ' — Paralelo ' . $c['paralelo'] . ' (' . ($turnos[$c['turno']] ?? $c['turno']) . ')') ?>
                      — <?= (int) $c['matriculados'] ?>/<?= (int) $c['cupo_maximo'] ?>
                    </option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
              <div class="form-text" id="infoCupo"></div>
            </div>
            <div class="col-md-3 mb-3">
              <label for="tipo_ingreso" class="form-label">Tipo de Ingreso<span class="required-star">*</span></label>
              <select id="tipo_ingreso" class="form-select" required>
                <?php foreach (['NUEVO', 'ANTIGUO', 'TRASLADO'] as $t): ?>
                  <option value="<?= $t ?>" <?= $tipoInicial === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
              </select>
              <div class="form-text">Sugerido: <?= htmlspecialchars($tipoInicial) ?></div>
            </div>
            <div class="col-md-3 mb-3">
              <label for="estado_matricula" class="form-label">Estado<span class="required-star">*</span></label>
              <select id="estado_matricula" class="form-select" required>
                <?php
                $estadoActual = $esEdicion ? $matricula['estado_matricula'] : 'INSCRITO';
                foreach (['INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO'] as $opcion) {
                    $sel = $estadoActual === $opcion ? ' selected' : '';
                    echo '<option value="' . $opcion . '"' . $sel . '>' . $opcion . '</option>';
                }
                ?>
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12 mb-3">
              <label for="observaciones" class="form-label">Observaciones</label>
              <textarea class="form-control" id="observaciones" rows="2" maxlength="1000"
                        placeholder="Ej: Traslado desde el Colegio X..."><?= $esEdicion ? htmlspecialchars($matricula['observaciones'] ?? '') : '' ?></textarea>
            </div>
          </div>

          <div class="btn-group-actions mt-4">
            <a href="<?= url('/matriculas') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
            <button type="submit" class="btn btn-primary px-4">
              <i class="fas fa-check-circle me-2"></i><?= $esEdicion ? 'Actualizar Matrícula' : 'Registrar Matrícula' ?>
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var esEdicion = document.getElementById('id_matricula') ? document.getElementById('id_matricula').value !== '' : false;
    if (!document.getElementById('formMatricula')) return;

    // --- Búsqueda de estudiantes (solo creación) ---
    var inputBusqueda = document.getElementById('buscadorEstudiante');
    var inputIdEstudiante = document.getElementById('id_estudiante');
    var listaResultados = document.getElementById('listaResultados');
    var contenedorResultados = document.getElementById('resultadosEstudiantes');
    var timer = null;

    if (inputBusqueda && !esEdicion) {
      inputBusqueda.addEventListener('input', function () {
        clearTimeout(timer);
        var q = this.value.trim();
        if (q.length < 2) {
          if (contenedorResultados) contenedorResultados.style.display = 'none';
          return;
        }
        timer = setTimeout(async function () {
          try {
            var result = await colegioEnviar('<?= url('/estudiantes/buscar') ?>?q=' + encodeURIComponent(q), 'GET');
            if (!result.success || !result.data.length) {
              if (listaResultados) listaResultados.innerHTML = '<div class="list-group-item text-muted">Sin resultados. Registre al estudiante primero.</div>';
              if (contenedorResultados) contenedorResultados.style.display = 'block';
              return;
            }
            listaResultados.innerHTML = result.data.map(function (e) {
              return '<button type="button" class="list-group-item list-group-item-action text-start" data-id="' + e.id_estudiante + '">' +
                '<strong>' + e.nombre + '</strong><br><small class="text-muted">CI ' + e.ci + (e.codigo_rude ? ' · RUDE ' + e.codigo_rude : '') + '</small></button>';
            }).join('');
            contenedorResultados.style.display = 'block';

            listaResultados.querySelectorAll('button').forEach(function (btn) {
              btn.addEventListener('click', function () {
                inputIdEstudiante.value = this.getAttribute('data-id');
                inputBusqueda.value = this.textContent.trim().split('\n')[0];
                contenedorResultados.style.display = 'none';
              });
            });
          } catch (err) {
            console.error(err);
          }
        }, 250);
      });

      document.addEventListener('click', function (e) {
        if (contenedorResultados && !contenedorResultados.contains(e.target) && e.target !== inputBusqueda) {
          contenedorResultados.style.display = 'none';
        }
      });
    }

    // --- Info de cupo ---
    var selectCurso = document.getElementById('id_curso_paralelo');
    var infoCupo = document.getElementById('infoCupo');
    if (selectCurso && infoCupo) {
      selectCurso.addEventListener('change', function () {
        var opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) { infoCupo.textContent = ''; return; }
        var mat = opt.getAttribute('data-matriculados');
        var cupo = opt.getAttribute('data-cupo');
        if (mat !== null && cupo !== null) {
          var libre = parseInt(cupo, 10) - parseInt(mat, 10);
          infoCupo.textContent = 'Cupo: ' + mat + '/' + cupo + (libre > 0 ? ' — ' + libre + ' lugar(es) libre(s)' : ' — SIN CUPO');
          infoCupo.className = 'form-text ' + (libre > 0 ? 'text-success' : 'text-danger');
        }
      });
      selectCurso.dispatchEvent(new Event('change'));
    }

    // --- Submit ---
    colegioFormulario({
      formId: 'formMatricula',
      url: esEdicion ? '<?= url('/matriculas/actualizar') ?>' : '<?= url('/matriculas/guardar') ?>',
      method: esEdicion ? 'PUT' : 'POST',
      payload: function () {
        var p = {
          id_curso_paralelo: document.getElementById('id_curso_paralelo').value,
          tipo_ingreso: document.getElementById('tipo_ingreso').value,
          fecha_matricula: document.getElementById('fecha_matricula').value,
          estado_matricula: document.getElementById('estado_matricula').value,
          observaciones: document.getElementById('observaciones').value.trim()
        };
        if (esEdicion) {
          p.id_matricula = document.getElementById('id_matricula').value;
        } else {
          p.id_estudiante = document.getElementById('id_estudiante').value;
        }
        return p;
      },
      redirect: '<?= url('/matriculas') ?>'
    });
  });
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
