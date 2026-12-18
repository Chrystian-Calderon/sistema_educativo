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
$idDocente = (int) ($_GET['id_docente'] ?? 0);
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
    $condiciones[] = 'a.id_curso_paralelo = ?';
    $parametros[] = $idCurso;
    $tipos .= 'i';
}
if ($idDocente > 0) {
    $condiciones[] = 'a.id_docente = ?';
    $parametros[] = $idDocente;
    $tipos .= 'i';
}
if ($buscar !== '') {
    $condiciones[] = '(m.nombre LIKE ? OR d.apellido_paterno LIKE ? OR d.apellido_materno LIKE ? OR d.nombres LIKE ?)';
    for ($i = 0; $i < 4; $i++) $parametros[] = "%{$buscar}%";
    $tipos .= 'ssss';
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $conexion->prepare(
    "SELECT COUNT(*) AS total
     FROM asignacion_materias a
     JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
     JOIN materias m ON m.id_materia = a.id_materia
     JOIN docentes d ON d.id_docente = a.id_docente
     {$where}"
);
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT a.*, m.nombre AS nombre_materia, m.codigo AS codigo_materia, m.area AS area_materia,
        d.nombres AS doc_nombres, d.apellido_paterno AS doc_ap, d.apellido_materno AS doc_am,
        d.estado AS doc_estado,
        ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel, c.paralelo, c.turno
        FROM asignacion_materias a
        JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
        JOIN gestiones ge ON ge.id_gestion = c.id_gestion
        JOIN grados g ON g.id_grado = c.id_grado
        JOIN niveles n ON n.id_nivel = g.id_nivel
        JOIN materias m ON m.id_materia = a.id_materia
        JOIN docentes d ON d.id_docente = a.id_docente
        {$where}
        ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC, m.nombre ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$asignaciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);
$docentes = $conexion->query(
    "SELECT id_docente, ci, nombres, apellido_paterno, apellido_materno
     FROM docentes WHERE estado = 'ACTIVO'
     ORDER BY apellido_paterno ASC"
)->fetch_all(MYSQLI_ASSOC);

$cursos = $conexion->query(
    "SELECT c.id_curso_paralelo, c.paralelo, ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel
     FROM cursos_paralelos c
     JOIN gestiones ge ON ge.id_gestion = c.id_gestion
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC"
)->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/asignaciones/index.php', [
    'asignaciones' => $asignaciones,
    'gestiones'    => $gestiones,
    'docentes'     => $docentes,
    'cursos'       => $cursos,
    'idGestion'    => $idGestion,
    'idCurso'      => $idCurso,
    'idDocente'    => $idDocente,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
