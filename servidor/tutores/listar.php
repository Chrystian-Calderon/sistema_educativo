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

$where = '';
$parametros = [];
$tipos = '';

if ($buscar !== '') {
    $where = 'WHERE t.apellido_paterno LIKE ? OR t.apellido_materno LIKE ? OR t.nombres LIKE ? OR t.ci LIKE ?';
    $parametros = ["%{$buscar}%", "%{$buscar}%", "%{$buscar}%", "%{$buscar}%"];
    $tipos = 'ssss';
}

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM tutores t {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT t.*,
        (SELECT COUNT(*) FROM estudiante_tutor et WHERE et.id_tutor = t.id_tutor) AS total_estudiantes
        FROM tutores t {$where}
        ORDER BY t.apellido_paterno ASC, t.apellido_materno ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$tutores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/tutores/index.php', [
    'tutores'      => $tutores,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
