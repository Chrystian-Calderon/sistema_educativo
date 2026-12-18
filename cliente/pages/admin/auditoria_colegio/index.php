<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auth.php');
require_once appPath('cliente/components/UiColegio.php');
requiereRol(['ADMIN']);

$pageTitle = 'Auditoría';
$pageStyles = ['cliente/assets/css/colegio-admin.css'];
ob_start();

$filtros = $filtros ?? [];
$totales = $totales ?? ['INSERT' => 0, 'UPDATE' => 0, 'DELETE' => 0];

$fmtJson = static function (?string $json): string {
    if ($json === null || $json === '') return '';
    $datos = json_decode($json, true);
    if (!is_array($datos)) return (string) $json;
    return json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: (string) $json;
};

$badgeAccion = static function (string $accion): string {
    return match ($accion) {
        'INSERT' => '<span class="badge bg-success">INSERT</span>',
        'UPDATE' => '<span class="badge bg-warning text-dark">UPDATE</span>',
        'DELETE' => '<span class="badge bg-danger">DELETE</span>',
        default => '<span class="badge bg-secondary">' . htmlspecialchars($accion) . '</span>',
    };
};
?>
<div class="container-fluid py-3 colegio-page">
  <div class="page-head">
    <div>
      <h3><i class="fas fa-shield-alt me-2"></i>Auditoría</h3>
      <p>Registro de cambios (INSERT/UPDATE/DELETE) en las tablas del sistema escolar.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <span class="badge bg-success fs-6"><?= (int) $totales['INSERT'] ?> INSERT</span>
      <span class="badge bg-warning text-dark fs-6"><?= (int) $totales['UPDATE'] ?> UPDATE</span>
      <span class="badge bg-danger fs-6"><?= (int) $totales['DELETE'] ?> DELETE</span>
    </div>
  </div>

  <form class="filtros-bar" method="get" action="<?= url('/auditoria-colegio') ?>">
    <input type="text" name="buscar" class="form-control" style="max-width: 240px;"
           placeholder="Usuario o ID de registro..." value="<?= htmlspecialchars($filtros['buscar'] ?? '') ?>">
    <select name="tabla" class="form-select" style="max-width: 220px;">
      <option value="">Todas las tablas</option>
      <?php foreach ($tablasAuditadas ?? [] as $t): ?>
        <option value="<?= htmlspecialchars($t) ?>" <?= ($filtros['tabla'] ?? '') === $t ? 'selected' : '' ?>>
          <?= htmlspecialchars($t) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="accion" class="form-select" style="max-width: 160px;">
      <option value="">Todas las acciones</option>
      <?php foreach (['INSERT', 'UPDATE', 'DELETE'] as $a): ?>
        <option value="<?= $a ?>" <?= ($filtros['accion'] ?? '') === $a ? 'selected' : '' ?>><?= $a ?></option>
      <?php endforeach; ?>
    </select>
    <label class="visually-hidden" for="fecha_desde">Desde</label>
    <input type="date" id="fecha_desde" name="fecha_desde" class="form-control" style="max-width: 170px;"
           value="<?= htmlspecialchars($filtros['fecha_desde'] ?? '') ?>">
    <label class="visually-hidden" for="fecha_hasta">Hasta</label>
    <input type="date" id="fecha_hasta" name="fecha_hasta" class="form-control" style="max-width: 170px;"
           value="<?= htmlspecialchars($filtros['fecha_hasta'] ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrar</button>
    <a href="<?= url('/auditoria-colegio') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-times me-1"></i>Limpiar
    </a>
  </form>

  <div class="table-responsive">
    <table class="table table-hover table-bordered align-middle text-center">
      <thead>
        <tr>
          <th style="width: 70px;">#</th>
          <th style="width: 170px;">Fecha</th>
          <th style="width: 130px;">Usuario</th>
          <th style="width: 170px;">Tabla</th>
          <th style="width: 100px;">Acción</th>
          <th style="width: 140px;">ID Registro</th>
          <th>Detalle</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($registros)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No hay registros de auditoría.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($registros as $r): ?>
            <tr>
              <td class="text-muted"><?= (int) $r['id_auditoria'] ?></td>
              <td class="text-start small"><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($r['fecha']))) ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($r['usuario'] ?? '—') ?></td>
              <td><span class="badge bg-dark"><?= htmlspecialchars($r['tabla']) ?></span></td>
              <td><?= $badgeAccion($r['accion']) ?></td>
              <td class="mono small"><?= htmlspecialchars($r['id_registro']) ?></td>
              <td class="text-start">
                <details>
                  <summary class="text-primary small" style="cursor: pointer;">Ver cambios</summary>
                  <div class="row g-2 mt-1">
                    <?php if ($r['datos_antes'] !== null): ?>
                      <div class="col-md-6">
                        <div class="small fw-semibold text-muted mb-1">Antes</div>
                        <pre class="bg-body-tertiary border rounded p-2 small mb-0 text-start"
                             style="max-height: 220px; overflow: auto;"><?= htmlspecialchars($fmtJson($r['datos_antes'])) ?></pre>
                      </div>
                    <?php endif; ?>
                    <?php if ($r['datos_despues'] !== null): ?>
                      <div class="col-md-6">
                        <div class="small fw-semibold text-muted mb-1">Después</div>
                        <pre class="bg-body-tertiary border rounded p-2 small mb-0 text-start"
                             style="max-height: 220px; overflow: auto;"><?= htmlspecialchars($fmtJson($r['datos_despues'])) ?></pre>
                      </div>
                    <?php endif; ?>
                  </div>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= colegioPaginacion((int) $paginaActual, (int) $totalPaginas, $basePagina, count($registros), (int) $total, 'registro', 'registros') ?>
</div>

<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/AdminLayout.php');
