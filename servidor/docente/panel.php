<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['DOCENTE']);

$sesion = sesionColegio();
$idDocente = (int) ($sesion['id_docente'] ?? 0);

if ($idDocente <= 0) {
    // Usuario DOCENTE sin docente vinculado: no hay asignaciones que mostrar
    pagina('cliente/pages/docente/panel.php', [
        'asignaciones' => [],
        'docente'      => null,
        'gestionActiva'=> null,
        'trimestres'   => [],
    ]);
    return;
}

$conexion = conectar();

// Datos del docente
$stmt = $conexion->prepare(
    'SELECT id_docente, ci, nombres, apellido_paterno, apellido_materno, especialidad, estado
     FROM docentes WHERE id_docente = ?'
);
$stmt->bind_param('i', $idDocente);
$stmt->execute();
$docente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Asignaciones del docente (solo gestiones no cerradas se muestran primero)
$stmt = $conexion->prepare(
    "SELECT a.id_asignacion, a.horas_semanales,
            m.id_materia, m.nombre AS nombre_materia, m.codigo AS codigo_materia,
            c.id_curso_paralelo, c.paralelo, c.turno,
            g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
            ge.id_gestion, ge.anio, ge.estado AS estado_gestion,
            (SELECT COUNT(*) FROM matriculas mt WHERE mt.id_curso_paralelo = c.id_curso_paralelo) AS alumnos,
            (SELECT COUNT(*) FROM criterios_evaluacion ce WHERE ce.id_asignacion = a.id_asignacion) AS criterios,
            (SELECT COUNT(*) FROM notas_trimestrales nt WHERE nt.id_asignacion = a.id_asignacion AND nt.estado = 'PUBLICADA') AS notas_publicadas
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

// Gestión activa + sus trimestres (contexto para el panel)
$gestionActiva = null;
$trimestres = [];
$stmt = $conexion->query(
    "SELECT id_gestion, anio, fecha_inicio, fecha_fin
     FROM gestiones WHERE estado = 'ACTIVA' ORDER BY anio DESC LIMIT 1"
);
$gestionActiva = $stmt->fetch_assoc();
if ($gestionActiva !== null) {
    $idGestion = (int) $gestionActiva['id_gestion'];
    $stmt = $conexion->prepare(
        'SELECT id_trimestre, numero, nombre, estado, fecha_inicio, fecha_fin
         FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED)'
    );
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conexion->close();

pagina('cliente/pages/docente/panel.php', [
    'asignaciones'  => $asignaciones,
    'docente'       => $docente,
    'gestionActiva' => $gestionActiva,
    'trimestres'    => $trimestres,
]);
