<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
require_once appPath('servidor/docente/helpers.php');

requiereRol(['DOCENTE'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];

    $idDocente = (int) (sesionColegio()['id_docente'] ?? 0);
    $idAsignacion = (int) ($datos['id_asignacion'] ?? 0);
    $idTrimestre = (int) ($datos['id_trimestre'] ?? 0);
    $nombre = trim($datos['nombre_actividad'] ?? '');
    $dimension = trim($datos['dimension'] ?? '');
    $puntajeMaximo = (float) ($datos['puntaje_maximo'] ?? 0);
    $ponderacion = (float) ($datos['ponderacion'] ?? 0);
    $fecha = trim($datos['fecha_evaluacion'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) > 100) {
        respuestaJson(false, 'La actividad es obligatoria y no puede exceder 100 caracteres.', null, 422);
    }
    if ($puntajeMaximo <= 0 || $puntajeMaximo > 1000) {
        respuestaJson(false, 'El puntaje máximo debe ser mayor que 0.', null, 422);
    }
    if ($ponderacion <= 0 || $ponderacion > 100) {
        respuestaJson(false, 'La ponderación debe estar entre 0.01 y 100.', null, 422);
    }
    if ($fecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        respuestaJson(false, 'La fecha de evaluación no es válida (Use AAAA-MM-DD).', null, 422);
    }

    $fechaSql = $fecha !== '' ? $fecha : null;
    $conexion->begin_transaction();

    $stmt = $conexion->prepare(
        'SELECT id_curso_paralelo FROM asignacion_materias
         WHERE id_asignacion = ? AND id_docente = ? FOR UPDATE'
    );
    $stmt->bind_param('ii', $idAsignacion, $idDocente);
    $stmt->execute();
    $asignacion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($asignacion === null) {
        $conexion->rollback();
        respuestaJson(false, 'La asignación no existe o no le pertenece.', null, 404);
    }

    $stmt = $conexion->prepare(
        'SELECT cp.id_gestion FROM cursos_paralelos cp
         WHERE cp.id_curso_paralelo = ?'
    );
    $stmt->bind_param('i', $asignacion['id_curso_paralelo']);
    $stmt->execute();
    $curso = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $trimestre = $curso === null
        ? null
        : docenteTrimestre($conexion, $idTrimestre, (int) $curso['id_gestion']);
    if ($trimestre === null) {
        $conexion->rollback();
        respuestaJson(false, 'El trimestre no pertenece a la gestión de la asignación.', null, 422);
    }
    if (trimestreCerrado($trimestre)) {
        $conexion->rollback();
        respuestaJson(false, 'El trimestre está CERRADO; no se pueden modificar calificaciones.', null, 409);
    }
    if (notasPublicadasExisten($conexion, $idAsignacion, $idTrimestre)) {
        $conexion->rollback();
        respuestaJson(false, 'Hay notas publicadas; los criterios no pueden modificarse.', null, 409);
    }

    $suma = sumaPonderaciones($conexion, $idAsignacion, $idTrimestre);
    if (round($suma + $ponderacion, 2) > 100.0) {
        $conexion->rollback();
        respuestaJson(false, 'La suma de ponderaciones no puede superar el 100%.', null, 422);
    }

    $dimensionSql = $dimension !== '' ? $dimension : null;
    $id = ejecutarMutacionAuditada($conexion, 'criterios_evaluacion', 'INSERT', null, function () use (
        $conexion, $idAsignacion, $idTrimestre, $nombre, $dimensionSql,
        $puntajeMaximo, $ponderacion, $fechaSql
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO criterios_evaluacion
                (id_asignacion, id_trimestre, nombre_actividad, dimension,
                 puntaje_maximo, ponderacion, fecha_evaluacion)
             VALUES (?, ?, TRIM(?), NULLIF(TRIM(?), \'\'), ?, ?, ?)'
        );
        $stmt->bind_param(
            'iissdds',
            $idAsignacion,
            $idTrimestre,
            $nombre,
            $dimensionSql,
            $puntajeMaximo,
            $ponderacion,
            $fechaSql
        );
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    }, true);
    $conexion->commit();

    respuestaJson(true, 'Criterio registrado correctamente.', ['id_criterio' => $id]);
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ((int) $e->getCode() === 1452) {
        respuestaJson(false, 'La asignación o el trimestre no existe.', null, 422);
    }
    error_log('Error al guardar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el criterio.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al guardar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el criterio.', null, 500);
} finally {
    $conexion->close();
}
