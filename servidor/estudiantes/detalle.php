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
    header('Location: ' . url('/estudiantes'));
    exit();
}

$stmt = $conexion->prepare('SELECT * FROM estudiantes WHERE id_estudiante = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$estudiante = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($estudiante === null) {
    $conexion->close();
    header('Location: ' . url('/estudiantes'));
    exit();
}

// Historial académico (RNF-04: solo lectura, nunca se reescribe)
$stmt = $conexion->prepare(
    "SELECT m.*, ge.anio, g.nombre AS nombre_grado, n.nombre AS nombre_nivel, c.paralelo, c.turno
     FROM matriculas m
     JOIN cursos_paralelos c ON c.id_curso_paralelo = m.id_curso_paralelo
     JOIN gestiones ge ON ge.id_gestion = c.id_gestion
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     WHERE m.id_estudiante = ?
     ORDER BY ge.anio DESC, g.orden ASC, c.paralelo ASC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$historial = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Tutores vinculados
$stmt = $conexion->prepare(
    "SELECT t.*, et.parentesco, et.es_contacto_principal, et.vive_con_estudiante
     FROM estudiante_tutor et
     JOIN tutores t ON t.id_tutor = et.id_tutor
     WHERE et.id_estudiante = ?
     ORDER BY et.es_contacto_principal DESC, t.apellido_paterno ASC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$tutoresVinculados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Tutores no vinculados (para el select)
$stmt = $conexion->prepare(
    "SELECT t.id_tutor, t.ci, t.nombres, t.apellido_paterno, t.apellido_materno, t.telefono_principal
     FROM tutores t
     WHERE t.id_tutor NOT IN (SELECT id_tutor FROM estudiante_tutor WHERE id_estudiante = ?)
     ORDER BY t.apellido_paterno ASC, t.apellido_materno ASC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$tutoresDisponibles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/estudiantes/detalle.php', [
    'estudiante'        => $estudiante,
    'historial'         => $historial,
    'tutoresVinculados' => $tutoresVinculados,
    'tutoresDisponibles'=> $tutoresDisponibles,
]);
