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

$idCriterio = (int) ($_GET['id'] ?? 0);
$idAsignacionPre = (int) ($_GET['id_asignacion'] ?? 0);
$idTrimestrePre = (int) ($_GET['id_trimestre'] ?? 0);

$criterio = null;

// Edición: cargar criterio y verificar propiedad
if ($idCriterio > 0) {
    $stmt = $conexion->prepare(
        'SELECT ce.*, tr.numero AS trimestre_numero, tr.nombre AS trimestre_nombre, tr.estado AS trimestre_estado,
                a.id_docente
         FROM criterios_evaluacion ce
         JOIN asignacion_materias a ON a.id_asignacion = ce.id_asignacion
         JOIN trimestres tr ON tr.id_trimestre = ce.id_trimestre
         WHERE ce.id_criterio = ?'
    );
    $stmt->bind_param('i', $idCriterio);
    $stmt->execute();
    $criterio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($criterio === null || (int) $criterio['id_docente'] !== $idDocente) {
        $conexion->close();
        header('Location: ' . url('/docente/criterios'));
        exit();
    }
    $idAsignacionPre = (int) $criterio['id_asignacion'];
    $idTrimestrePre = (int) $criterio['id_trimestre'];
}

// Asignaciones del docente
$asignaciones = [];
if ($idDocente > 0) {
    $stmt = $conexion->prepare(
        "SELECT a.id_asignacion,
                m.nombre AS nombre_materia, m.codigo AS codigo_materia,
                c.paralelo, c.id_gestion,
                g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
                ge.anio, ge.estado AS estado_gestion
         FROM asignacion_materias a
         JOIN materias m ON m.id_materia = a.id_materia
         JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
         JOIN grados g ON g.id_grado = c.id_grado
         JOIN niveles n ON n.id_nivel = g.id_nivel
         JOIN gestiones ge ON ge.id_gestion = c.id_gestion
         WHERE a.id_docente = ?
         ORDER BY (ge.estado = 'ACTIVA') DESC, ge.anio DESC, m.nombre ASC"
    );
    $stmt->bind_param('i', $idDocente);
    $stmt->execute();
    $asignaciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Trimestres de la gestión de la asignación seleccionada
$trimestres = [];
$asignacionSel = null;
if ($idAsignacionPre > 0) {
    $asignacionSel = docenteAsignacion($conexion, $idAsignacionPre, $idDocente);
    if ($asignacionSel !== null) {
        $idGestion = (int) $asignacionSel['id_gestion'];
        $stmt = $conexion->prepare(
            'SELECT id_trimestre, numero, nombre, estado, fecha_inicio, fecha_fin
             FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED)'
        );
        $stmt->bind_param('i', $idGestion);
        $stmt->execute();
        $trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// Estado de bloqueo (RNF-05) para el trimestre seleccionado
$bloqueado = false;
$motivoBloqueo = '';
foreach ($trimestres as $t) {
    if ((int) $t['id_trimestre'] === $idTrimestrePre) {
        if (trimestreCerrado($t)) {
            $bloqueado = true;
            $motivoBloqueo = 'El trimestre está CERRADO: no se pueden modificar criterios (RNF-05).';
        } elseif ($idAsignacionPre > 0 && notasPublicadasExisten($conexion, $idAsignacionPre, $idTrimestrePre)) {
            $bloqueado = true;
            $motivoBloqueo = 'Ya hay notas PUBLICADAS para esta materia y trimestre: la composición no puede cambiar (RNF-05).';
        }
        break;
    }
}

$sumaPonderacion = ($idAsignacionPre > 0 && $idTrimestrePre > 0)
    ? sumaPonderaciones($conexion, $idAsignacionPre, $idTrimestrePre, $idCriterio)
    : 0.0;

$conexion->close();

pagina('cliente/pages/docente/criterios_form.php', [
    'criterio'        => $criterio,
    'asignaciones'    => $asignaciones,
    'asignacionSel'   => $asignacionSel,
    'trimestres'      => $trimestres,
    'idAsignacionPre' => $idAsignacionPre,
    'idTrimestrePre'  => $idTrimestrePre,
    'bloqueado'       => $bloqueado,
    'motivoBloqueo'   => $motivoBloqueo,
    'sumaPonderacion' => $sumaPonderacion,
]);
