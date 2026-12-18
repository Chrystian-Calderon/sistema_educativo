<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
require_once appPath('servidor/helpers/error_procedimiento.php');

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

    // RNF-04: el procedimiento modifica únicamente esta matrícula histórica.
    $stmt = $conexion->prepare('CALL sp_actualizar_matricula(?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('iissss', $id, $idCurso, $tipoIngreso, $fechaMatricula, $estadoMatricula, $observaciones);
    $stmt->execute();
    $stmt->close();

    respuestaJson(true, 'Matrícula actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'El estudiante ya está matriculado en ese curso-paralelo.', null, 422);
    }
    error_log('Error al actualizar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la matrícula.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la matrícula.', null, 500);
} finally {
    $conexion->close();
}
