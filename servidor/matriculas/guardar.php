<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $idEstudiante = (int) ($datos['id_estudiante'] ?? 0);
    $idCurso = (int) ($datos['id_curso_paralelo'] ?? 0);
    $tipoIngreso = trim($datos['tipo_ingreso'] ?? '');
    $fechaMatricula = trim($datos['fecha_matricula'] ?? date('Y-m-d'));
    $estadoMatricula = trim($datos['estado_matricula'] ?? 'INSCRITO');
    $observaciones = trim($datos['observaciones'] ?? '');

    if ($idEstudiante <= 0 || $idCurso <= 0) {
        respuestaJson(false, 'Seleccione el estudiante y el curso-paralelo.', null, 422);
    }
    if (!in_array($tipoIngreso, ['NUEVO', 'ANTIGUO', 'TRASLADO'], true)) {
        respuestaJson(false, 'El tipo de ingreso debe ser NUEVO, ANTIGUO o TRASLADO.', null, 422);
    }
    if (!in_array($estadoMatricula, ['INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO'], true)) {
        $estadoMatricula = 'INSCRITO';
    }
    if (DateTime::createFromFormat('Y-m-d', $fechaMatricula) === false) {
        respuestaJson(false, 'La fecha de matrícula no es válida.', null, 422);
    }

    $conexion->begin_transaction();

    $stmt = $conexion->prepare('SELECT estado FROM estudiantes WHERE id_estudiante = ? FOR UPDATE');
    $stmt->bind_param('i', $idEstudiante);
    $stmt->execute();
    $estudiante = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($estudiante === null) {
        $conexion->rollback();
        respuestaJson(false, 'El estudiante no existe en el padrón.', null, 422);
    }
    if ($estudiante['estado'] !== 'ACTIVO') {
        $conexion->rollback();
        respuestaJson(false, 'El estudiante debe estar ACTIVO para matricularse.', null, 422);
    }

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
         WHERE id_estudiante = ? AND id_curso_paralelo = ?'
    );
    $stmt->bind_param('ii', $idEstudiante, $idCurso);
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

    $id = ejecutarMutacionAuditada($conexion, 'matriculas', 'INSERT', null, function () use (
        $conexion, $idEstudiante, $idCurso, $tipoIngreso, $fechaMatricula, $estadoMatricula, $observaciones
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO matriculas
                (id_estudiante, id_curso_paralelo, tipo_ingreso, fecha_matricula, estado_matricula, observaciones)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'iissss',
            $idEstudiante,
            $idCurso,
            $tipoIngreso,
            $fechaMatricula,
            $estadoMatricula,
            $observaciones
        );
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    }, true);
    $conexion->commit();

    respuestaJson(true, 'Matrícula registrada correctamente.', ['id_matricula' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'El estudiante ya está matriculado en ese curso-paralelo.', null, 422);
    }
    error_log('Error al registrar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la matrícula.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al registrar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la matrícula.', null, 500);
} finally {
    $conexion->close();
}
