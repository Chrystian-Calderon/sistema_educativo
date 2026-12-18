<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['DOCENTE']);

$pageTitle = 'Registro de Notas';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$hayCriterios = !empty($criterios);
$soloLectura = $bloqueado;
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-pen-square me-2"></i>Registro de Notas (CU-06)</h3>
      <p>
        Capture las calificaciones por criterio; la nota final se calcula automáticamente.
        Las notas en <strong>PUBLICADA</strong> son inmutables (RNF-05).
      </p>
    </div>
    <?php if ($asignacion !== null && $trimestreSel !== null && !$soloLectura): ?>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" id="btnGuardar">
          <i class="fas fa-save me-2"></i>Guardar borrador
        </button>
        <button type="button" class="btn btn-success" id="btnPublicarTodas">
          <i class="fas fa-upload me-2"></i>Publicar todas
        </button>
      </div>
    <?php endif; ?>
  </div>

  <!-- Selector -->
  <form class="filtros-bar" method="get" action="<?= url('/docente/notas') ?>">
    <select name="id_asignacion" class="form-select" style="max-width: 340px;" required>
      <option value="">Seleccione una materia...</option>
      <?php foreach ($asignaciones as $a): ?>
        <option value="<?= (int) $a['id_asignacion'] ?>" <?= (int) $idAsignacion === (int) $a['id_asignacion'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($a['anio'] . ' · ' . $a['nombre_materia'] . ' — ' . $a['nombre_grado'] . ' ' . $a['paralelo']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($trimestres)): ?>
      <select name="id_trimestre" class="form-select" style="max-width: 240px;">
        <?php foreach ($trimestres as $t): ?>
          <option value="<?= (int) $t['id_trimestre'] ?>" <?= (int) $idTrimestre === (int) $t['id_trimestre'] ? 'selected' : '' ?>>
            T<?= (int) $t['numero'] ?> — <?= htmlspecialchars($t['nombre']) ?> (<?= $t['estado'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Cargar</button>
  </form>

  <?php if ($asignacion === null): ?>
    <div class="alert alert-info">
      <i class="fas fa-info-circle me-2"></i>Seleccione una materia para registrar sus notas.
    </div>
  <?php else: ?>

    <?php if ($soloLectura): ?>
      <div class="alert alert-warning">
        <i class="fas fa-lock me-2"></i><?= htmlspecialchars($motivoBloqueo) ?>
      </div>
    <?php endif; ?>

    <!-- Contexto -->
    <div class="card mb-3">
      <div class="card-body py-2 d-flex flex-wrap gap-4 align-items-center">
        <div>
          <span class="detalle-label">Materia</span>
          <div class="detalle-valor">
            <?= htmlspecialchars($asignacion['nombre_materia']) ?>
            <span class="badge bg-dark"><?= (int) $asignacion['anio'] ?></span>
          </div>
        </div>
        <div>
          <span class="detalle-label">Curso</span>
          <div class="detalle-valor">
            <?= htmlspecialchars($asignacion['nombre_nivel'] . ' ' . $asignacion['nombre_grado']) ?>
            <span class="badge bg-primary"><?= $asignacion['paralelo'] ?></span>
          </div>
        </div>
        <div>
          <span class="detalle-label">Trimestre</span>
          <div class="detalle-valor">
            <?php if ($trimestreSel !== null): ?>
              T<?= (int) $trimestreSel['numero'] ?> — <?= htmlspecialchars($trimestreSel['nombre']) ?>
              <span class="badge badge-estado-trimestre-<?= $trimestreSel['estado'] ?>"><?= $trimestreSel['estado'] ?></span>
            <?php endif; ?>
          </div>
        </div>
        <div>
          <span class="detalle-label">Alumnos</span>
          <div class="detalle-valor"><?= count($alumnos) ?></div>
        </div>
        <div class="ms-auto text-end">
          <a href="<?= url('/docente/criterios?id_asignacion=' . (int) $idAsignacion . '&id_trimestre=' . (int) $idTrimestre) ?>"
             class="btn btn-sm btn-outline-primary">
            <i class="fas fa-list-ol me-1"></i>Criterios
          </a>
        </div>
      </div>
    </div>

    <?php if (!$hayCriterios): ?>
      <div class="alert alert-secondary">
        <i class="fas fa-info-circle me-2"></i>
        Esta materia no tiene criterios para este trimestre:
        se registra una <strong>nota directa del trimestre (0–100)</strong>.
        <a href="<?= url('/docente/criterios/nuevo?id_asignacion=' . (int) $idAsignacion . '&id_trimestre=' . (int) $idTrimestre) ?>">
          Crear criterios
        </a> para desglose por actividades.
      </div>
    <?php endif; ?>

    <!-- Grid de notas -->
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle text-center" id="gridNotas">
        <thead>
          <tr>
            <th rowspan="2" class="text-start">#</th>
            <th rowspan="2" class="text-start">Estudiante</th>
            <?php if ($hayCriterios): ?>
              <?php foreach ($criterios as $c): ?>
                <th title="<?= htmlspecialchars(($c['dimension'] ?? '') !== '' ? $c['dimension'] . ' · ' : '') ?>Máx. <?= number_format((float) $c['puntaje_maximo'], 2) ?>">
                  <?= htmlspecialchars($c['nombre_actividad']) ?>
                  <br><small class="fw-normal"><?= number_format((float) $c['ponderacion'], 2) ?>% · máx. <?= number_format((float) $c['puntaje_maximo'], 2) ?></small>
                </th>
              <?php endforeach; ?>
            <?php else: ?>
              <th>Nota directa (0–100)</th>
            <?php endif; ?>
            <th>Nota final</th>
            <th>Estado</th>
            <th width="210">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($alumnos)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">No hay alumnos matriculados en este curso.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($alumnos as $i => $al): ?>
              <?php
              $idMat = (int) $al['id_matricula'];
              $notaRow = $notas[$idMat] ?? null;
              $publicada = $notaRow !== null && $notaRow['estado'] === 'PUBLICADA';
              $filaBloqueada = $soloLectura || $publicada;
              $nombreEst = trim($al['apellido_paterno'] . ' ' . ($al['apellido_materno'] ?? '') . ', ' . $al['nombres']);
              ?>
              <tr data-id-matricula="<?= $idMat ?>" data-publicada="<?= $publicada ? '1' : '0' ?>">
                <td><?= $i + 1 ?></td>
                <td class="text-start fw-semibold">
                  <?= htmlspecialchars($nombreEst) ?>
                  <br><small class="text-muted">CI <?= htmlspecialchars($al['ci']) ?></small>
                  <?php if ($al['estado_matricula'] !== 'INSCRITO'): ?>
                    <span class="badge bg-warning text-dark"><?= $al['estado_matricula'] ?></span>
                  <?php endif; ?>
                </td>

                <?php if ($hayCriterios): ?>
                  <?php foreach ($criterios as $c): ?>
                    <?php
                    $idCrit = (int) $c['id_criterio'];
                    $key = $idMat . ':' . $idCrit;
                    $valor = $detalle[$key] ?? null;
                    $max = number_format((float) $c['puntaje_maximo'], 2, '.', '');
                    ?>
                    <td>
                      <input type="number" class="form-control form-control-sm nota-input text-center"
                             min="0" max="<?= $max ?>" step="0.01"
                             data-id-criterio="<?= $idCrit ?>" data-max="<?= $max ?>"
                             value="<?= $valor !== null ? htmlspecialchars(number_format((float) $valor, 2, '.', '')) : '' ?>"
                             placeholder="—"
                             <?= $filaBloqueada ? 'disabled' : '' ?>>
                    </td>
                  <?php endforeach; ?>
                <?php else: ?>
                  <td>
                    <input type="number" class="form-control form-control-sm nota-directa text-center"
                           min="0" max="100" step="0.01"
                           value="<?= $notaRow !== null ? htmlspecialchars(number_format((float) $notaRow['nota_final_trimestre'], 2, '.', '')) : '' ?>"
                           placeholder="0–100"
                           <?= $filaBloqueada ? 'disabled' : '' ?>>
                  </td>
                <?php endif; ?>

                <td>
                  <span class="badge bg-dark fs-6 nota-final">
                    <?= $notaRow !== null ? number_format((float) $notaRow['nota_final_trimestre'], 2) : '—' ?>
                  </span>
                </td>
                <td>
                  <?php if ($publicada): ?>
                    <span class="badge badge-nota-PUBLICADA">PUBLICADA</span>
                  <?php elseif ($notaRow !== null): ?>
                    <span class="badge badge-nota-BORRADOR">BORRADOR</span>
                  <?php else: ?>
                    <span class="badge bg-light text-muted border">SIN NOTA</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!$filaBloqueada): ?>
                    <button type="button" class="btn btn-sm btn-outline-success btn-publicar" title="Publicar este estudiante">
                      <i class="fas fa-upload"></i> Publicar
                    </button>
                  <?php else: ?>
                    <span class="text-muted" title="<?= $publicada ? 'Nota publicada (inmutable)' : 'Trimestre cerrado' ?>">
                      <i class="fas fa-lock"></i>
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="alert alert-secondary mt-2 mb-0" id="leyendaCalculo">
      <i class="fas fa-calculator me-2"></i>
      <?php if ($hayCriterios): ?>
        Nota final = Σ (nota ÷ puntaje máximo) × ponderación — se recalcula automáticamente al capturar.
      <?php else: ?>
        La nota final es la nota directa del trimestre (0–100).
      <?php endif; ?>
    </div>

  <?php endif; ?>
</div>

<?= colegioToastContainer() ?>

<script src="<?= url('/cliente/assets/js/colegio-admin.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var esCriterios = <?= $hayCriterios ? 'true' : 'false' ?>;
  var idAsignacion = <?= (int) $idAsignacion ?>;
  var idTrimestre = <?= (int) $idTrimestre ?>;
  var urlGuardar = '<?= url('/docente/notas/guardar') ?>';
  var urlPublicar = '<?= url('/docente/notas/publicar') ?>';

  // Metadatos de criterios para el cálculo en el cliente
  var criterios = {};
  <?php foreach ($criterios as $c): ?>
    criterios[<?= (int) $c['id_criterio'] ?>] = {
      max: <?= (float) $c['puntaje_maximo'] ?>,
      ponderacion: <?= (float) $c['ponderacion'] ?>
    };
  <?php endforeach; ?>

  function filaEditada(tr) {
    return tr.getAttribute('data-publicada') !== '1' && !tr.querySelector('.nota-input:disabled, .nota-directa:disabled');
  }

  function recalcularFila(tr) {
    var badge = tr.querySelector('.nota-final');
    if (!badge) return;

    if (!esCriterios) {
      var directa = tr.querySelector('.nota-directa');
      var v = directa && directa.value !== '' ? parseFloat(directa.value) : null;
      badge.textContent = v === null ? '—' : v.toFixed(2);
      return;
    }

    var total = 0;
    var hayAlgo = false;
    tr.querySelectorAll('.nota-input').forEach(function (input) {
      if (input.value === '') return;
      hayAlgo = true;
      var meta = criterios[parseInt(input.dataset.idCriterio, 10)];
      if (!meta || meta.max <= 0) return;
      var v = parseFloat(input.value);
      if (isNaN(v)) return;
      total += (v / meta.max) * meta.ponderacion;
    });
    badge.textContent = hayAlgo ? Math.min(100, total).toFixed(2) : '—';
  }

  document.querySelectorAll('#gridNotas tbody tr[data-id-matricula]').forEach(function (tr) {
    tr.querySelectorAll('.nota-input, .nota-directa').forEach(function (input) {
      input.addEventListener('input', function () { recalcularFila(tr); });
    });
    recalcularFila(tr);
  });

  function recolectarFilas() {
    var filas = [];
    document.querySelectorAll('#gridNotas tbody tr[data-id-matricula]').forEach(function (tr) {
      if (!filaEditada(tr)) return;
      var idMat = parseInt(tr.getAttribute('data-id-matricula'), 10);
      var fila = { id_matricula: idMat, notas: {}, nota_directa: null };
      var hayValor = false;

      if (esCriterios) {
        tr.querySelectorAll('.nota-input').forEach(function (input) {
          if (input.value === '') return;
          fila.notas[input.dataset.idCriterio] = input.value;
          hayValor = true;
        });
      } else {
        var d = tr.querySelector('.nota-directa');
        if (d && d.value !== '') {
          fila.nota_directa = d.value;
          hayValor = true;
        }
      }
      if (hayValor) filas.push(fila);
    });
    return filas;
  }

  var btnGuardar = document.getElementById('btnGuardar');
  if (btnGuardar) {
    btnGuardar.addEventListener('click', async function () {
      var filas = recolectarFilas();
      if (filas.length === 0) {
        colegioToast('No hay notas capturadas para guardar.', 'warning');
        return;
      }
      btnGuardar.disabled = true;
      try {
        var result = await colegioEnviar(urlGuardar, 'POST', {
          id_asignacion: idAsignacion,
          id_trimestre: idTrimestre,
          filas: filas
        });
        if (result && result.success) {
          colegioToast(result.message || 'Notas guardadas.', 'success');
          setTimeout(function () { window.location.reload(); }, 900);
        } else {
          colegioToast((result && result.message) || 'No se pudieron guardar las notas.', 'danger');
        }
      } catch (e) {
        colegioToast('Error de conexión al guardar.', 'danger');
      } finally {
        btnGuardar.disabled = false;
      }
    });
  }

  async function publicar(idMatricula) {
    var payload = { id_asignacion: idAsignacion, id_trimestre: idTrimestre };
    if (idMatricula) payload.id_matricula = idMatricula;
    try {
      var result = await colegioEnviar(urlPublicar, 'POST', payload);
      if (result && result.success) {
        colegioToast(result.message || 'Notas publicadas.', 'success');
        setTimeout(function () { window.location.reload(); }, 900);
      } else {
        colegioToast((result && result.message) || 'No se pudieron publicar las notas.', 'danger');
      }
    } catch (e) {
      colegioToast('Error de conexión al publicar.', 'danger');
    }
  }

  document.querySelectorAll('.btn-publicar').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var tr = btn.closest('tr');
      publicar(parseInt(tr.getAttribute('data-id-matricula'), 10));
    });
  });

  var btnTodas = document.getElementById('btnPublicarTodas');
  if (btnTodas) {
    btnTodas.addEventListener('click', function () {
      if (!confirm('¿Publicar TODAS las notas en borrador de esta materia y trimestre? Después no podrán modificarse (RNF-05).')) return;
      publicar(null);
    });
  }
});
</script>
<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
