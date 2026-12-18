<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$porPagina = 10;
$paginaActual = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($paginaActual < 1) $paginaActual = 1;

$buscar = trim($_GET['buscar'] ?? '');
$estado = trim($_GET['estado'] ?? '');

$condiciones = [];
$parametros = [];
$tipos = '';

if ($buscar !== '') {
    $condiciones[] = '(e.apellido_paterno LIKE ? OR e.apellido_materno LIKE ? OR e.nombres LIKE ? OR e.ci LIKE ? OR e.codigo_rude LIKE ?)';
    for ($i = 0; $i < 5; $i++) $parametros[] = "%{$buscar}%";
    $tipos .= 'sssss';
}
if ($estado !== '' && in_array($estado, ['ACTIVO', 'RETIRADO', 'GRADUADO', 'SUSPENDIDO'], true)) {
    $condiciones[] = 'e.estado = ?';
    $parametros[] = $estado;
    $tipos .= 's';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM estudiantes e {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT e.*,
        (SELECT COUNT(*) FROM matriculas m WHERE m.id_estudiante = e.id_estudiante) AS total_matriculas
        FROM estudiantes e {$where}
        ORDER BY e.apellido_paterno ASC, e.apellido_materno ASC, e.nombres ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$estudiantes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/estudiantes/index.php', [
    'estudiantes'  => $estudiantes,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
    'estado'       => $estado,
]);
