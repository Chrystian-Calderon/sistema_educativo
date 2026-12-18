<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$matricula = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM matriculas WHERE id_matricula = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $matricula = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Estudiante preseleccionado (?estudiante=X)
$estudiantePre = (int) ($_GET['estudiante'] ?? 0);
$estudiantePreData = null;
if ($estudiantePre > 0) {
    $stmt = $conexion->prepare(
        "SELECT id_estudiante, ci, codigo_rude, nombres, apellido_paterno, apellido_materno, estado
         FROM estudiantes WHERE id_estudiante = ? LIMIT 1"
    );
    $stmt->bind_param('i', $estudiantePre);
    $stmt->execute();
    $estudiantePreData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Sugerir tipo de ingreso: si ya tiene matrículas previas → ANTIGUO
$tipoSugerido = 'NUEVO';
if ($estudiantePreData !== null) {
    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM matriculas WHERE id_estudiante = ?');
    $stmt->bind_param('i', $estudiantePre);
    $stmt->execute();
    $previas = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($previas > 0) $tipoSugerido = 'ANTIGUO';
}

// Gestiones y cursos disponibles
$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);
$gestionActiva = null;
foreach ($gestiones as $g) {
    if ($g['estado'] === 'ACTIVA') {
        $gestionActiva = $g;
        break;
    }
}

$cursos = [];
if ($gestionActiva !== null) {
    $stmt = $conexion->prepare(
        "SELECT c.id_curso_paralelo, c.paralelo, c.turno, c.cupo_maximo,
                g.id_grado, g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_curso_paralelo = c.id_curso_paralelo) AS matriculados
         FROM cursos_paralelos c
         JOIN grados g ON g.id_grado = c.id_grado
         JOIN niveles n ON n.id_nivel = g.id_nivel
         WHERE c.id_gestion = ?
         ORDER BY n.nombre ASC, g.orden ASC, c.paralelo ASC, c.turno ASC"
    );
    $idActiva = (int) $gestionActiva['id_gestion'];
    $stmt->bind_param('i', $idActiva);
    $stmt->execute();
    $cursos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Si es edición, cargar datos del estudiante y curso actual
if ($matricula !== null) {
    $stmt = $conexion->prepare(
        "SELECT id_estudiante, ci, codigo_rude, nombres, apellido_paterno, apellido_materno, estado
         FROM estudiantes WHERE id_estudiante = ? LIMIT 1"
    );
    $stmt->bind_param('i', $matricula['id_estudiante']);
    $stmt->execute();
    $estudiantePreData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Asegurar que el curso actual figure en el select con datos legibles
    $stmt = $conexion->prepare(
        "SELECT c.id_curso_paralelo, c.paralelo, c.turno, c.cupo_maximo,
                g.id_grado, g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_curso_paralelo = c.id_curso_paralelo) AS matriculados
         FROM cursos_paralelos c
         JOIN grados g ON g.id_grado = c.id_grado
         JOIN niveles n ON n.id_nivel = g.id_nivel
         WHERE c.id_curso_paralelo = ? LIMIT 1"
    );
    $idCursoActual = (int) $matricula['id_curso_paralelo'];
    $stmt->bind_param('i', $idCursoActual);
    $stmt->execute();
    $cursoActual = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($cursoActual !== null) {
        $existeEnLista = false;
        foreach ($cursos as $c) {
            if ((int) $c['id_curso_paralelo'] === $idCursoActual) {
                $existeEnLista = true;
                break;
            }
        }
        if (!$existeEnLista) {
            $cursos[] = $cursoActual;
        }
    }
}

$conexion->close();

pagina('cliente/pages/admin/matriculas/form.php', [
    'matricula'        => $matricula,
    'estudiantePre'    => $estudiantePreData,
    'tipoSugerido'     => $tipoSugerido,
    'gestionActiva'    => $gestionActiva,
    'cursos'           => $cursos,
]);
