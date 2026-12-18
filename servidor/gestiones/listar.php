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
    $condiciones[] = 'CAST(anio AS CHAR) LIKE ?';
    $parametros[] = "%{$buscar}%";
    $tipos .= 's';
}
if ($estado !== '' && in_array($estado, ['PLANIFICACION', 'ACTIVA', 'CERRADA'], true)) {
    $condiciones[] = 'estado = ?';
    $parametros[] = $estado;
    $tipos .= 's';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM gestiones {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT g.*,
        (SELECT COUNT(*) FROM trimestres t WHERE t.id_gestion = g.id_gestion) AS total_trimestres,
        (SELECT COUNT(*) FROM cursos_paralelos c WHERE c.id_gestion = g.id_gestion) AS total_cursos
        FROM gestiones g {$where}
        ORDER BY g.anio DESC LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$gestiones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/gestiones/index.php', [
    'gestiones'    => $gestiones,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
    'estado'       => $estado,
]);
