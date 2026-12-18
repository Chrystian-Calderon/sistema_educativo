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
$area = trim($_GET['area'] ?? '');

$condiciones = [];
$parametros = [];
$tipos = '';

if ($buscar !== '') {
    $condiciones[] = '(m.nombre LIKE ? OR m.codigo LIKE ?)';
    $parametros[] = "%{$buscar}%";
    $parametros[] = "%{$buscar}%";
    $tipos .= 'ss';
}
if ($area !== '') {
    $condiciones[] = 'm.area = ?';
    $parametros[] = $area;
    $tipos .= 's';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM materias m {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT m.*,
        (SELECT COUNT(*) FROM asignacion_materias a WHERE a.id_materia = m.id_materia) AS total_asignaciones
        FROM materias m {$where}
        ORDER BY m.area ASC, m.nombre ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$materias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Áreas distintas para el filtro
$areas = $conexion->query(
    "SELECT DISTINCT area FROM materias WHERE area IS NOT NULL AND area <> '' ORDER BY area ASC"
)->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/materias/index.php', [
    'materias'     => $materias,
    'areas'        => array_column($areas, 'area'),
    'areaSel'      => $area,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
