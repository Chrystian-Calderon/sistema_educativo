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

$idGestion = (int) ($_GET['id_gestion'] ?? 0);
$idGrado = (int) ($_GET['id_grado'] ?? 0);
$buscar = trim($_GET['buscar'] ?? '');

$condiciones = [];
$parametros = [];
$tipos = '';

if ($idGestion > 0) {
    $condiciones[] = 'c.id_gestion = ?';
    $parametros[] = $idGestion;
    $tipos .= 'i';
}
if ($idGrado > 0) {
    $condiciones[] = 'c.id_grado = ?';
    $parametros[] = $idGrado;
    $tipos .= 'i';
}
if ($buscar !== '') {
    $condiciones[] = '(g.nombre LIKE ? OR n.nombre LIKE ?)';
    $parametros[] = "%{$buscar}%";
    $parametros[] = "%{$buscar}%";
    $tipos .= 'ss';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM cursos_paralelos c {$where}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT c.*, g.nombre AS nombre_grado, n.nombre AS nombre_nivel, ge.anio,
        (SELECT COUNT(*) FROM matriculas m WHERE m.id_curso_paralelo = c.id_curso_paralelo) AS matriculados,
        (SELECT COUNT(*) FROM asignacion_materias a WHERE a.id_curso_paralelo = c.id_curso_paralelo) AS total_materias
        FROM cursos_paralelos c
        JOIN grados g ON g.id_grado = c.id_grado
        JOIN niveles n ON n.id_nivel = g.id_nivel
        JOIN gestiones ge ON ge.id_gestion = c.id_gestion
        {$where}
        ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC, c.turno ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$cursos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);
$grados = $conexion->query(
    'SELECT g.id_grado, g.nombre, n.nombre AS nombre_nivel
     FROM grados g JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY n.nombre ASC, g.orden ASC'
)->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/cursos/index.php', [
    'cursos'       => $cursos,
    'gestiones'    => $gestiones,
    'grados'       => $grados,
    'idGestion'    => $idGestion,
    'idGrado'      => $idGrado,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
