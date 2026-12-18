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
$idNivel = (int) ($_GET['id_nivel'] ?? 0);

$condiciones = [];
$parametros = [];
$tipos = '';

if ($buscar !== '') {
    $condiciones[] = 'g.nombre LIKE ?';
    $parametros[] = "%{$buscar}%";
    $tipos .= 's';
}
if ($idNivel > 0) {
    $condiciones[] = 'g.id_nivel = ?';
    $parametros[] = $idNivel;
    $tipos .= 'i';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM grados g {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT g.*, n.nombre AS nombre_nivel,
        (SELECT COUNT(*) FROM cursos_paralelos c WHERE c.id_grado = g.id_grado) AS total_cursos
        FROM grados g
        JOIN niveles n ON n.id_nivel = g.id_nivel
        {$where}
        ORDER BY n.nombre ASC, g.orden ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$grados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Select de niveles para el filtro
$niveles = $conexion->query('SELECT id_nivel, nombre FROM niveles ORDER BY nombre ASC')->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/grados/index.php', [
    'grados'       => $grados,
    'niveles'      => $niveles,
    'idNivel'      => $idNivel,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
