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

    $stmt = $conexion->prepare('CALL sp_registrar_matricula(?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('iissss', $idEstudiante, $idCurso, $tipoIngreso, $fechaMatricula, $estadoMatricula, $observaciones);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $id = (int) $resultado->fetch_assoc()['id_matricula'];
    $resultado->free();
    $stmt->close();

    respuestaJson(true, 'Matrícula registrada correctamente.', ['id_matricula' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'El estudiante ya está matriculado en ese curso-paralelo.', null, 422);
    }
    error_log('Error al registrar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la matrícula.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la matrícula.', null, 500);
} finally {
    $conexion->close();
}
