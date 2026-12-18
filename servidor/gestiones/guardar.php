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

    $anio = (int) ($datos['anio'] ?? 0);
    $fechaInicio = trim($datos['fecha_inicio'] ?? '');
    $fechaFin = trim($datos['fecha_fin'] ?? '');
    $estado = trim($datos['estado'] ?? 'PLANIFICACION');

    if ($anio < 1990 || $anio > 2100) {
        respuestaJson(false, 'Ingrese un año válido (1990–2100).', null, 422);
    }
    if ($fechaInicio === '' || $fechaFin === '' || !validarFecha($fechaInicio) || !validarFecha($fechaFin)) {
        respuestaJson(false, 'Ingrese fechas de inicio y fin válidas.', null, 422);
    }
    if ($fechaFin <= $fechaInicio) {
        respuestaJson(false, 'La fecha de fin debe ser posterior a la fecha de inicio.', null, 422);
    }
    if (!in_array($estado, ['PLANIFICACION', 'ACTIVA', 'CERRADA'], true)) {
        $estado = 'PLANIFICACION';
    }

    $stmt = $conexion->prepare('CALL sp_crear_gestion(?, ?, ?, ?)');
    $stmt->bind_param('isss', $anio, $fechaInicio, $fechaFin, $estado);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $idGestion = (int) $resultado->fetch_assoc()['id_gestion'];
    $resultado->free();
    $stmt->close();

    respuestaJson(true, 'Gestión creada correctamente con sus tres trimestres.', [
        'id_gestion' => (int) $idGestion,
    ]);
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe una gestión para ese año.', null, 422);
    }
    error_log('Error al crear gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al crear la gestión.', null, 500);
} catch (Throwable $e) {
    error_log('Error al crear gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al crear la gestión.', null, 500);
} finally {
    $conexion->close();
}

function validarFecha(string $fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}
