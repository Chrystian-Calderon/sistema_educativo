<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$porPagina = 15;
$paginaActual = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($paginaActual < 1) $paginaActual = 1;

$idGestion = (int) ($_GET['id_gestion'] ?? 0);
$idTrimestre = (int) ($_GET['id_trimestre'] ?? 0);
$idCurso = (int) ($_GET['id_curso'] ?? 0);
$idMateria = (int) ($_GET['id_materia'] ?? 0);
$estado = trim($_GET['estado'] ?? '');
$buscar = trim($_GET['buscar'] ?? '');

$condiciones = [];
$parametros = [];
$tipos = '';

if ($idGestion > 0) {
    $condiciones[] = 'c.id_gestion = ?';
    $parametros[] = $idGestion;
    $tipos .= 'i';
}
if ($idTrimestre > 0) {
    $condiciones[] = 'nt.id_trimestre = ?';
    $parametros[] = $idTrimestre;
    $tipos .= 'i';
}
if ($idCurso > 0) {
    $condiciones[] = 'a.id_curso_paralelo = ?';
    $parametros[] = $idCurso;
    $tipos .= 'i';
}
if ($idMateria > 0) {
    $condiciones[] = 'a.id_materia = ?';
    $parametros[] = $idMateria;
    $tipos .= 'i';
}
if ($estado !== '' && in_array($estado, ['BORRADOR', 'PUBLICADA'], true)) {
    $condiciones[] = 'nt.estado = ?';
    $parametros[] = $estado;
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
     FROM notas_trimestrales nt
     JOIN matriculas m ON m.id_matricula = nt.id_matricula
     JOIN estudiantes e ON e.id_estudiante = m.id_estudiante
     JOIN asignacion_materias a ON a.id_asignacion = nt.id_asignacion
     JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
     {$where}"
);
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT nt.*, m.id_estudiante,
        e.ci AS est_ci, e.nombres AS est_nombres, e.apellido_paterno AS est_ap, e.apellido_materno AS est_am,
        mat.nombre AS nombre_materia,
        d.nombres AS doc_nombres, d.apellido_paterno AS doc_ap, d.apellido_materno AS doc_am,
        ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel, cp.paralelo, cp.turno,
        tr.numero AS trimestre_numero, tr.nombre AS trimestre_nombre, tr.estado AS trimestre_estado,
        (SELECT COUNT(*) FROM detalle_notas dn WHERE dn.id_matricula = nt.id_matricula
             AND dn.id_criterio IN (SELECT id_criterio FROM criterios_evaluacion WHERE id_asignacion = nt.id_asignacion)) AS notas_detalle
        FROM notas_trimestrales nt
        JOIN matriculas m ON m.id_matricula = nt.id_matricula
        JOIN estudiantes e ON e.id_estudiante = m.id_estudiante
        JOIN asignacion_materias a ON a.id_asignacion = nt.id_asignacion
        JOIN materias mat ON mat.id_materia = a.id_materia
        JOIN docentes d ON d.id_docente = a.id_docente
        JOIN cursos_paralelos cp ON cp.id_curso_paralelo = a.id_curso_paralelo
        JOIN gestiones ge ON ge.id_gestion = cp.id_gestion
        JOIN grados g ON g.id_grado = cp.id_grado
        JOIN niveles n ON n.id_nivel = g.id_nivel
        JOIN trimestres tr ON tr.id_trimestre = nt.id_trimestre
        {$where}
        ORDER BY ge.anio DESC, tr.numero ASC, n.nombre ASC, g.orden ASC, cp.paralelo ASC,
                 mat.nombre ASC, e.apellido_paterno ASC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$notas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);

$trimestres = [];
if ($idGestion > 0) {
    $stmt = $conexion->prepare('SELECT id_trimestre, numero, nombre, estado FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED)');
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$cursos = $conexion->query(
    "SELECT c.id_curso_paralelo, c.paralelo, ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel
     FROM cursos_paralelos c
     JOIN gestiones ge ON ge.id_gestion = c.id_gestion
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC"
)->fetch_all(MYSQLI_ASSOC);

$materias = $conexion->query('SELECT id_materia, nombre FROM materias ORDER BY nombre ASC')->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/notas/index.php', [
    'notas'        => $notas,
    'gestiones'    => $gestiones,
    'trimestres'   => $trimestres,
    'cursos'       => $cursos,
    'materias'     => $materias,
    'idGestion'    => $idGestion,
    'idTrimestre'  => $idTrimestre,
    'idCurso'      => $idCurso,
    'idMateria'    => $idMateria,
    'estado'       => $estado,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total'        => $total,
    'buscar'       => $buscar,
]);
