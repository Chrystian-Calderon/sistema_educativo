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
$trimestreSel = null;
$criterios = [];
$alumnos = [];
$notas = [];        // id_matricula => fila de notas_trimestrales
$detalle = [];     // "id_matricula:id_criterio" => nota_obtenida
$bloqueado = false;
$motivoBloqueo = '';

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
        if (trimestreCerrado($trimestreSel)) {
            $bloqueado = true;
            $motivoBloqueo = 'El trimestre está CERRADO: las notas son inmutables (RNF-05). Solo consulta.';
        }

        $idCurso = (int) $asignacion['id_curso_paralelo'];

        // Criterios del docente para esta materia y trimestre
        $stmt = $conexion->prepare(
            'SELECT id_criterio, nombre_actividad, dimension, puntaje_maximo, ponderacion, fecha_evaluacion
             FROM criterios_evaluacion
             WHERE id_asignacion = ? AND id_trimestre = ?
             ORDER BY fecha_evaluacion ASC, id_criterio ASC'
        );
        $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
        $stmt->execute();
        $criterios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Alumnos matriculados en el curso
        $stmt = $conexion->prepare(
            "SELECT m.id_matricula, m.estado_matricula, m.fecha_matricula,
                    e.id_estudiante, e.ci, e.nombres, e.apellido_paterno, e.apellido_materno
             FROM matriculas m
             JOIN estudiantes e ON e.id_estudiante = m.id_estudiante
             WHERE m.id_curso_paralelo = ?
             ORDER BY e.apellido_paterno ASC, e.apellido_materno ASC, e.nombres ASC"
        );
        $stmt->bind_param('i', $idCurso);
        $stmt->execute();
        $alumnos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Notas consolidadas existentes
        $stmt = $conexion->prepare(
            'SELECT id_nota_trimestral, id_matricula, nota_final_trimestre, estado, fecha_cierre
             FROM notas_trimestrales
             WHERE id_asignacion = ? AND id_trimestre = ?'
        );
        $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $fila) {
            $notas[(int) $fila['id_matricula']] = $fila;
        }
        $stmt->close();

        // Detalle de calificaciones por criterio
        if (!empty($criterios) && !empty($alumnos)) {
            $idsMatriculas = array_map(static fn(array $a): int => (int) $a['id_matricula'], $alumnos);
            $idsCriterios = array_map(static fn(array $c): int => (int) $c['id_criterio'], $criterios);
            $phM = implode(',', array_fill(0, count($idsMatriculas), '?'));
            $phC = implode(',', array_fill(0, count($idsCriterios), '?'));

            $sql = "SELECT id_matricula, id_criterio, nota_obtenida
                    FROM detalle_notas
                    WHERE id_matricula IN ({$phM}) AND id_criterio IN ({$phC})";
            $stmt = $conexion->prepare($sql);
            $tipos = str_repeat('i', count($idsMatriculas) + count($idsCriterios));
            $stmt->bind_param($tipos, ...array_merge($idsMatriculas, $idsCriterios));
            $stmt->execute();
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $fila) {
                $detalle[$fila['id_matricula'] . ':' . $fila['id_criterio']] = $fila['nota_obtenida'];
            }
            $stmt->close();
        }
    }
}

$conexion->close();

pagina('cliente/pages/docente/notas_index.php', [
    'asignaciones' => $asignaciones,
    'asignacion'   => $asignacion,
    'trimestres'   => $trimestres,
    'trimestreSel' => $trimestreSel,
    'criterios'    => $criterios,
    'alumnos'      => $alumnos,
    'notas'        => $notas,
    'detalle'      => $detalle,
    'bloqueado'    => $bloqueado,
    'motivoBloqueo'=> $motivoBloqueo,
    'idAsignacion' => $idAsignacion,
    'idTrimestre'  => $idTrimestre,
]);
