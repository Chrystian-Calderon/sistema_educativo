<?php
declare(strict_types=1);

/**
 * Helpers del portal de docentes (Fase 2).
 * Todas las operaciones se limitan a las asignaciones del docente en sesión.
 */

/**
 * Carga una asignación SOLO si pertenece al docente indicado.
 * Devuelve la fila con datos de curso/gestión o null.
 */
function docenteAsignacion(mysqli $conexion, int $idAsignacion, int $idDocente): ?array
{
    if ($idAsignacion <= 0 || $idDocente <= 0) {
        return null;
    }

    $stmt = $conexion->prepare(
        "SELECT a.id_asignacion, a.id_curso_paralelo, a.id_materia, a.id_docente,
                m.nombre AS nombre_materia, m.codigo AS codigo_materia,
                c.paralelo, c.turno, c.id_gestion,
                g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
                ge.anio, ge.estado AS estado_gestion
         FROM asignacion_materias a
         JOIN materias m ON m.id_materia = a.id_materia
         JOIN cursos_paralelos c ON c.id_curso_paralelo = a.id_curso_paralelo
         JOIN grados g ON g.id_grado = c.id_grado
         JOIN niveles n ON n.id_nivel = g.id_nivel
         JOIN gestiones ge ON ge.id_gestion = c.id_gestion
         WHERE a.id_asignacion = ? AND a.id_docente = ?
         LIMIT 1"
    );
    $stmt->bind_param('ii', $idAsignacion, $idDocente);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $fila ?: null;
}

/**
 * Carga un trimestre si pertenece a la gestión dada.
 */
function docenteTrimestre(mysqli $conexion, int $idTrimestre, int $idGestion): ?array
{
    if ($idTrimestre <= 0) {
        return null;
    }

    $stmt = $conexion->prepare(
        'SELECT id_trimestre, id_gestion, numero, nombre, estado, fecha_inicio, fecha_fin
         FROM trimestres WHERE id_trimestre = ? AND id_gestion = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $idTrimestre, $idGestion);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $fila ?: null;
}

/**
 * RNF-05: true si el trimestre está CERRADO (bloquea altas/bajas/cambios de notas).
 */
function trimestreCerrado(array $trimestre): bool
{
    return ($trimestre['estado'] ?? '') === 'CERRADO';
}

/**
 * ¿Existe alguna nota PUBLICADA para esta asignación + trimestre?
 * Si existe, no se deben modificar criterios ni notas (la composición ya fue publicada).
 */
function notasPublicadasExisten(mysqli $conexion, int $idAsignacion, int $idTrimestre): bool
{
    $stmt = $conexion->prepare(
        "SELECT COUNT(*) AS n FROM notas_trimestrales
         WHERE id_asignacion = ? AND id_trimestre = ? AND estado = 'PUBLICADA'"
    );
    $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
    $stmt->execute();
    $n = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    return $n > 0;
}

/**
 * Suma actual de ponderaciones de los criterios de una asignación+trimestre,
 * excluyendo opcionalmente un criterio (para edición).
 */
function sumaPonderaciones(mysqli $conexion, int $idAsignacion, int $idTrimestre, int $excluirCriterio = 0): float
{
    $sql = 'SELECT COALESCE(SUM(ponderacion), 0) AS s FROM criterios_evaluacion
            WHERE id_asignacion = ? AND id_trimestre = ?';
    if ($excluirCriterio > 0) {
        $sql .= ' AND id_criterio <> ?';
    }

    $stmt = $conexion->prepare($sql);
    if ($excluirCriterio > 0) {
        $stmt->bind_param('iii', $idAsignacion, $idTrimestre, $excluirCriterio);
    } else {
        $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
    }
    $stmt->execute();
    $s = (float) $stmt->get_result()->fetch_assoc()['s'];
    $stmt->close();

    return $s;
}

/**
 * Calcula la nota final consolidada para una matrícula:
 *   con criterios → Σ (nota/puntaje) × ponderacion
 *   sin criterios → nota directa (0–100)
 */
function calcularNotaFinal(mysqli $conexion, int $idMatricula, int $idAsignacion, int $idTrimestre, ?float $notaDirecta = null): float
{
    $stmt = $conexion->prepare(
        'SELECT ce.puntaje_maximo, ce.ponderacion, dn.nota_obtenida
         FROM criterios_evaluacion ce
         LEFT JOIN detalle_notas dn
                ON dn.id_criterio = ce.id_criterio AND dn.id_matricula = ?
         WHERE ce.id_asignacion = ? AND ce.id_trimestre = ?'
    );
    $stmt->bind_param('iii', $idMatricula, $idAsignacion, $idTrimestre);
    $stmt->execute();
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($filas)) {
        return max(0.0, min(100.0, $notaDirecta ?? 0.0));
    }

    $total = 0.0;
    foreach ($filas as $f) {
        if ($f['nota_obtenida'] === null) {
            continue;
        }
        $puntaje = (float) $f['puntaje_maximo'];
        if ($puntaje <= 0) {
            continue;
        }
        $total += ((float) $f['nota_obtenida'] / $puntaje) * (float) $f['ponderacion'];
    }

    return round(min(100.0, max(0.0, $total)), 2);
}
