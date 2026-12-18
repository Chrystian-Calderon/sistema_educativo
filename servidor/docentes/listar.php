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
    $condiciones[] = '(d.apellido_paterno LIKE ? OR d.apellido_materno LIKE ? OR d.nombres LIKE ? OR d.ci LIKE ? OR d.especialidad LIKE ?)';
    for ($i = 0; $i < 5; $i++) $parametros[] = "%{$buscar}%";
    $tipos .= 'sssss';
}
if ($estado !== '' && in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
    $condiciones[] = 'd.estado = ?';
    $parametros[] = $estado;
    $tipos .= 's';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM docentes d {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT d.*,
        (SELECT COUNT(*) FROM asignacion_materias a WHERE a.id_docente = d.id_docente) AS total_asignaciones
        FROM docentes d {$where}
        ORDER BY d.apellido_paterno ASC, d.apellido_materno ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$docentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/docentes/index.php', [
    'docentes'     => $docentes,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
    'estado'       => $estado,
]);
