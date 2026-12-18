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
    $where = 'WHERE nombre LIKE ?';
    $parametros = ["%{$buscar}%"];
    $tipos = 's';
}

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM niveles {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT n.*,
        (SELECT COUNT(*) FROM grados g WHERE g.id_nivel = n.id_nivel) AS total_grados
        FROM niveles n {$where}
        ORDER BY n.nombre ASC LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$niveles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/niveles/index.php', [
    'niveles'      => $niveles,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
