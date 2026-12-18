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

    $id = (int) ($datos['id_gestion'] ?? 0);
    $anio = (int) ($datos['anio'] ?? 0);
    $fechaInicio = trim($datos['fecha_inicio'] ?? '');
    $fechaFin = trim($datos['fecha_fin'] ?? '');
    $estado = trim($datos['estado'] ?? '');

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de gestión no válido.', null, 422);
    }
    if ($anio < 1990 || $anio > 2100) {
        respuestaJson(false, 'Ingrese un año válido (1990–2100).', null, 422);
    }
    if ($fechaInicio === '' || $fechaFin === ''
        || DateTime::createFromFormat('Y-m-d', $fechaInicio) === false
        || DateTime::createFromFormat('Y-m-d', $fechaFin) === false) {
        respuestaJson(false, 'Ingrese fechas de inicio y fin válidas.', null, 422);
    }
    if ($fechaFin <= $fechaInicio) {
        respuestaJson(false, 'La fecha de fin debe ser posterior a la fecha de inicio.', null, 422);
    }
    if (!in_array($estado, ['PLANIFICACION', 'ACTIVA', 'CERRADA'], true)) {
        respuestaJson(false, 'Estado no válido.', null, 422);
    }

    $stmt = $conexion->prepare('CALL sp_actualizar_gestion(?, ?, ?, ?, ?)');
    $stmt->bind_param('iisss', $id, $anio, $fechaInicio, $fechaFin, $estado);
    $stmt->execute();
    $stmt->close();

    respuestaJson(true, 'Gestión actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe una gestión para ese año.', null, 422);
    }
    error_log('Error al actualizar gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la gestión.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la gestión.', null, 500);
} finally {
    $conexion->close();
}
