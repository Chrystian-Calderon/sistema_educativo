<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $conexion->close();
    header('Location: ' . url('/notas'));
    exit();
}

// Nota consolidada
$stmt = $conexion->prepare(
    "SELECT nt.*, m.id_estudiante, m.fecha_matricula,
            e.ci AS est_ci, e.nombres AS est_nombres,
            e.apellido_paterno AS est_ap, e.apellido_materno AS est_am,
            mat.nombre AS nombre_materia, mat.codigo AS codigo_materia,
            d.nombres AS doc_nombres, d.apellido_paterno AS doc_ap, d.apellido_materno AS doc_am,
            ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
            cp.paralelo, cp.turno,
            tr.numero AS trimestre_numero, tr.nombre AS trimestre_nombre,
            tr.estado AS trimestre_estado, tr.fecha_inicio AS tr_inicio, tr.fecha_fin AS tr_fin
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
     WHERE nt.id_nota_trimestral = ? LIMIT 1"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$nota = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($nota === null) {
    $conexion->close();
    header('Location: ' . url('/notas'));
    exit();
}

// Criterios del docente + detalle de notas del estudiante
$stmt = $conexion->prepare(
    "SELECT ce.id_criterio, ce.nombre_actividad, ce.dimension, ce.puntaje_maximo,
            ce.ponderacion, ce.fecha_evaluacion,
            dn.nota_obtenida, dn.observacion, dn.fecha_registro
     FROM criterios_evaluacion ce
     LEFT JOIN detalle_notas dn
            ON dn.id_criterio = ce.id_criterio AND dn.id_matricula = ?
     WHERE ce.id_asignacion = ? AND ce.id_trimestre = ?
     ORDER BY ce.fecha_evaluacion ASC, ce.id_criterio ASC"
);
$idMatricula = (int) $nota['id_matricula'];
$idAsignacion = (int) $nota['id_asignacion'];
$idTrimestre = (int) $nota['id_trimestre'];
$stmt->bind_param('iii', $idMatricula, $idAsignacion, $idTrimestre);
$stmt->execute();
$detalle = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Otras notas del mismo estudiante en la gestión (contexto)
$stmt = $conexion->prepare(
    "SELECT nt.id_nota_trimestral, nt.nota_final_trimestre, nt.estado,
            mat.nombre AS nombre_materia, tr.numero AS trimestre_numero
     FROM notas_trimestrales nt
     JOIN asignacion_materias a ON a.id_asignacion = nt.id_asignacion
     JOIN materias mat ON mat.id_materia = a.id_materia
     JOIN cursos_paralelos cp ON cp.id_curso_paralelo = a.id_curso_paralelo
     JOIN gestiones ge ON ge.id_gestion = cp.id_gestion
     JOIN trimestres tr ON tr.id_trimestre = nt.id_trimestre
     WHERE nt.id_matricula = ? AND ge.id_gestion = (SELECT c2.id_gestion FROM cursos_paralelos c2
            JOIN asignacion_materias a2 ON a2.id_curso_paralelo = c2.id_curso_paralelo
            WHERE a2.id_asignacion = ?)
     ORDER BY tr.numero ASC, mat.nombre ASC"
);
$stmt->bind_param('ii', $idMatricula, $idAsignacion);
$stmt->execute();
$otrasNotas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/notas/detalle.php', [
    'nota'       => $nota,
    'detalle'    => $detalle,
    'otrasNotas' => $otrasNotas,
]);
