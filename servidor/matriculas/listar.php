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
$idCurso = (int) ($_GET['id_curso'] ?? 0);
$tipoIngreso = trim($_GET['tipo_ingreso'] ?? '');
$estadoMatricula = trim($_GET['estado_matricula'] ?? '');
$buscar = trim($_GET['buscar'] ?? '');

$condiciones = [];
$parametros = [];
$tipos = '';

if ($idGestion > 0) {
    $condiciones[] = 'c.id_gestion = ?';
    $parametros[] = $idGestion;
    $tipos .= 'i';
}
if ($idCurso > 0) {
    $condiciones[] = 'm.id_curso_paralelo = ?';
    $parametros[] = $idCurso;
    $tipos .= 'i';
}
if ($tipoIngreso !== '' && in_array($tipoIngreso, ['NUEVO', 'ANTIGUO', 'TRASLADO'], true)) {
    $condiciones[] = 'm.tipo_ingreso = ?';
    $parametros[] = $tipoIngreso;
    $tipos .= 's';
}
if ($estadoMatricula !== '' && in_array($estadoMatricula, ['INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO'], true)) {
    $condiciones[] = 'm.estado_matricula = ?';
    $parametros[] = $estadoMatricula;
    $tipos .= 's';
}
if ($buscar !== '') {
    $condiciones[] = '(e.apellido_paterno LIKE ? OR e.apellido_materno LIKE ? OR e.nombres LIKE ? OR e.ci LIKE ?)';
    for ($i = 0; $i < 4; $i++) $parametros[] = "%{$buscar}%";
    $tipos .= 'ssss';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare(
    "SELECT COUNT(*) AS total
     FROM matriculas m
     JOIN estudiantes e ON e.id_estudiante = m.id_estudiante
     JOIN cursos_paralelos c ON c.id_curso_paralelo = m.id_curso_paralelo
     {$where}"
);
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT m.*, e.ci AS est_ci, e.nombres AS est_nombres,
        e.apellido_paterno AS est_ap, e.apellido_materno AS est_am, e.estado AS est_estado,
        ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel, c.paralelo, c.turno,
        (SELECT COUNT(*) FROM notas_trimestrales nt WHERE nt.id_matricula = m.id_matricula) AS total_notas
        FROM matriculas m
        JOIN estudiantes e ON e.id_estudiante = m.id_estudiante
        JOIN cursos_paralelos c ON c.id_curso_paralelo = m.id_curso_paralelo
        JOIN gestiones ge ON ge.id_gestion = c.id_gestion
        JOIN grados g ON g.id_grado = c.id_grado
        JOIN niveles n ON n.id_nivel = g.id_nivel
        {$where}
        ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC,
                 e.apellido_paterno ASC, e.apellido_materno ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$matriculas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);
$cursos = $conexion->query(
    "SELECT c.id_curso_paralelo, c.paralelo, c.turno, ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel
     FROM cursos_paralelos c
     JOIN gestiones ge ON ge.id_gestion = c.id_gestion
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC"
)->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/matriculas/index.php', [
    'matriculas'      => $matriculas,
    'gestiones'       => $gestiones,
    'cursos'          => $cursos,
    'idGestion'       => $idGestion,
    'idCurso'         => $idCurso,
    'tipoIngreso'     => $tipoIngreso,
    'estadoMatricula' => $estadoMatricula,
    'paginaActual'    => $paginaActual,
    'totalPaginas'    => $totalPaginas,
    'total'           => $total,
    'buscar'          => $buscar,
]);
