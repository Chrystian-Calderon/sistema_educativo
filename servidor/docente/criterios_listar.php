<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
require_once appPath('servidor/docente/helpers.php');

requiereRol(['DOCENTE']);

$sesion = sesionColegio();
$idDocente = (int) ($sesion['id_docente'] ?? 0);
$conexion = conectar();

// Asignaciones del docente
$asignaciones = [];
if ($idDocente > 0) {
    $stmt = $conexion->prepare(
        "SELECT a.id_asignacion,
                m.nombre AS nombre_materia, m.codigo AS codigo_materia,
                c.id_curso_paralelo, c.paralelo, c.id_gestion,
                g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
                ge.anio, ge.estado AS estado_gestion
         FROM asignacion_materias a
         JOIN materias m ON m.id_materia = a.id_materia
         JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
         JOIN grados g ON g.id_grado = c.id_grado
         JOIN niveles n ON n.id_nivel = g.id_nivel
         JOIN gestiones ge ON ge.id_gestion = c.id_gestion
         WHERE a.id_docente = ?
         ORDER BY (ge.estado = 'ACTIVA') DESC, ge.anio DESC, n.nombre ASC, g.orden ASC, c.paralelo ASC, m.nombre ASC"
    );
    $stmt->bind_param('i', $idDocente);
    $stmt->execute();
    $asignaciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$idAsignacion = (int) ($_GET['id_asignacion'] ?? 0);
$idTrimestre = (int) ($_GET['id_trimestre'] ?? 0);

$asignacion = null;
$trimestres = [];
$criterios = [];
$trimestreSel = null;
$sumaPonderacion = 0.0;

if ($idAsignacion > 0) {
    $asignacion = docenteAsignacion($conexion, $idAsignacion, $idDocente);
}

if ($asignacion !== null) {
    $idGestion = (int) $asignacion['id_gestion'];
    $stmt = $conexion->prepare(
        'SELECT id_trimestre, numero, nombre, estado, fecha_inicio, fecha_fin
         FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED)'
    );
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Trimestre por defecto: el seleccionado, o el primero
    foreach ($trimestres as $t) {
        if ((int) $t['id_trimestre'] === $idTrimestre) {
            $trimestreSel = $t;
            break;
        }
    }
    if ($trimestreSel === null && !empty($trimestres)) {
        $trimestreSel = $trimestres[0];
        $idTrimestre = (int) $trimestreSel['id_trimestre'];
    }

    if ($trimestreSel !== null) {
        $stmt = $conexion->prepare(
            'SELECT id_criterio, nombre_actividad, dimension, puntaje_maximo,
                    ponderacion, fecha_evaluacion
             FROM criterios_evaluacion
             WHERE id_asignacion = ? AND id_trimestre = ?
             ORDER BY fecha_evaluacion ASC, id_criterio ASC'
        );
        $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
        $stmt->execute();
        $criterios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $sumaPonderacion = sumaPonderaciones($conexion, $idAsignacion, $idTrimestre);
    }
}

$conexion->close();

pagina('cliente/pages/docente/criterios_index.php', [
    'asignaciones'   => $asignaciones,
    'asignacion'     => $asignacion,
    'trimestres'     => $trimestres,
    'trimestreSel'   => $trimestreSel,
    'criterios'      => $criterios,
    'sumaPonderacion'=> $sumaPonderacion,
    'idAsignacion'   => $idAsignacion,
    'idTrimestre'    => $idTrimestre,
]);
