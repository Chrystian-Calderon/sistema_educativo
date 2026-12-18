<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$asignacion = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM asignacion_materias WHERE id_asignacion = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $asignacion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$materias = $conexion->query(
    'SELECT id_materia, codigo, nombre, area FROM materias ORDER BY nombre ASC'
)->fetch_all(MYSQLI_ASSOC);

$docentes = $conexion->query(
    "SELECT id_docente, ci, nombres, apellido_paterno, apellido_materno, estado
     FROM docentes ORDER BY estado ASC, apellido_paterno ASC"
)->fetch_all(MYSQLI_ASSOC);

$cursos = $conexion->query(
    "SELECT c.id_curso_paralelo, c.paralelo, c.turno, ge.anio, ge.estado AS estado_gestion,
            g.nombre AS nombre_grado, n.nombre AS nombre_nivel
     FROM cursos_paralelos c
     JOIN gestiones ge ON ge.id_gestion = c.id_gestion
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC"
)->fetch_all(MYSQLI_ASSOC);

$cursoPre = (int) ($_GET['curso'] ?? 0);

$conexion->close();

pagina('cliente/pages/admin/asignaciones/form.php', [
    'asignacion' => $asignacion,
    'materias'   => $materias,
    'docentes'   => $docentes,
    'cursos'     => $cursos,
    'cursoPre'   => $cursoPre,
]);
