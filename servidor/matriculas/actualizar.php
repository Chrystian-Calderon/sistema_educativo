<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $id = (int) ($datos['id_matricula'] ?? 0);
    $idCurso = (int) ($datos['id_curso_paralelo'] ?? 0);
    $tipoIngreso = trim($datos['tipo_ingreso'] ?? '');
    $fechaMatricula = trim($datos['fecha_matricula'] ?? '');
    $estadoMatricula = trim($datos['estado_matricula'] ?? 'INSCRITO');
    $observaciones = trim($datos['observaciones'] ?? '');

    if ($id <= 0 || $idCurso <= 0) {
        respuestaJson(false, 'Complete los campos obligatorios.', null, 422);
    }
    if (!in_array($tipoIngreso, ['NUEVO', 'ANTIGUO', 'TRASLADO'], true)) {
        respuestaJson(false, 'Tipo de ingreso no válido.', null, 422);
    }
    if (!in_array($estadoMatricula, ['INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO'], true)) {
        respuestaJson(false, 'Estado de matrícula no válido.', null, 422);
    }
    if (DateTime::createFromFormat('Y-m-d', $fechaMatricula) === false) {
        respuestaJson(false, 'La fecha de matrícula no es válida.', null, 422);
    }

    // RNF-04: modificar solamente la matrícula indicada conserva el historial.
    $conexion->begin_transaction();
    $stmt = $conexion->prepare(
        'SELECT id_estudiante, id_curso_paralelo
         FROM matriculas WHERE id_matricula = ? FOR UPDATE'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $matricula = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($matricula === null) {
        $conexion->rollback();
        respuestaJson(false, 'No se encontró la matrícula.', null, 404);
    }

    $idCursoActual = (int) $matricula['id_curso_paralelo'];
    if ($idCurso !== $idCursoActual) {
        $stmt = $conexion->prepare(
            'SELECT COALESCE(cp.cupo_maximo, 0) AS cupo, ge.estado AS estado_gestion
             FROM cursos_paralelos cp
             JOIN gestiones ge ON ge.id_gestion = cp.id_gestion
             WHERE cp.id_curso_paralelo = ? FOR UPDATE'
        );
        $stmt->bind_param('i', $idCurso);
        $stmt->execute();
        $curso = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($curso === null) {
            $conexion->rollback();
            respuestaJson(false, 'El curso-paralelo no existe.', null, 422);
        }
        if ($curso['estado_gestion'] !== 'ACTIVA') {
            $conexion->rollback();
            respuestaJson(false, 'Solo puede matricular en una gestión ACTIVA.', null, 422);
        }

        $stmt = $conexion->prepare(
            'SELECT COUNT(*) AS n FROM matriculas
             WHERE id_estudiante = ? AND id_curso_paralelo = ? AND id_matricula <> ?'
        );
        $stmt->bind_param('iii', $matricula['id_estudiante'], $idCurso, $id);
        $stmt->execute();
        $duplicada = (int) $stmt->get_result()->fetch_assoc()['n'] > 0;
        $stmt->close();
        if ($duplicada) {
            $conexion->rollback();
            respuestaJson(false, 'El estudiante ya está matriculado en ese curso-paralelo.', null, 422);
        }

        $stmt = $conexion->prepare(
            'SELECT COUNT(*) AS n FROM matriculas WHERE id_curso_paralelo = ?'
        );
        $stmt->bind_param('i', $idCurso);
        $stmt->execute();
        $matriculados = (int) $stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        if ($matriculados >= (int) $curso['cupo']) {
            $conexion->rollback();
            respuestaJson(false, 'El curso no tiene cupo disponible.', null, 422);
        }
    }

    $actualizada = ejecutarMutacionAuditada($conexion, 'matriculas', 'UPDATE', $id, function () use (
        $conexion, $idCurso, $tipoIngreso, $fechaMatricula, $estadoMatricula, $observaciones, $id
    ): bool {
        $stmt = $conexion->prepare(
            'UPDATE matriculas
             SET id_curso_paralelo = ?, tipo_ingreso = ?, fecha_matricula = ?,
                 estado_matricula = ?, observaciones = ?
             WHERE id_matricula = ?'
        );
        $stmt->bind_param(
            'issssi',
            $idCurso,
            $tipoIngreso,
            $fechaMatricula,
            $estadoMatricula,
            $observaciones,
            $id
        );
        $stmt->execute();
        $stmt->close();
        return true;
    }, true);
    if ($actualizada === null) {
        $conexion->rollback();
        respuestaJson(false, 'No se encontró la matrícula.', null, 404);
    }
    $conexion->commit();

    respuestaJson(true, 'Matrícula actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'El estudiante ya está matriculado en ese curso-paralelo.', null, 422);
    }
    error_log('Error al actualizar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la matrícula.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al actualizar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la matrícula.', null, 500);
} finally {
    $conexion->close();
}
