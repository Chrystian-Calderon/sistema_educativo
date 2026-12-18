<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $idTrimestre = (int) ($datos['id_trimestre'] ?? 0);
    $fechaInicio = trim($datos['fecha_inicio'] ?? '');
    $fechaFin = trim($datos['fecha_fin'] ?? '');
    $estado = trim($datos['estado'] ?? '');

    if ($idTrimestre <= 0) {
        respuestaJson(false, 'Identificador de trimestre no válido.', null, 422);
    }
    if (DateTime::createFromFormat('Y-m-d', $fechaInicio) === false
        || DateTime::createFromFormat('Y-m-d', $fechaFin) === false) {
        respuestaJson(false, 'Fechas del trimestre no válidas.', null, 422);
    }
    if ($fechaFin <= $fechaInicio) {
        respuestaJson(false, 'La fecha de fin del trimestre debe ser posterior a la de inicio.', null, 422);
    }
    if (!in_array($estado, ['ABIERTO', 'CERRADO'], true)) {
        respuestaJson(false, 'Estado de trimestre no válido.', null, 422);
    }

    $actualizado = ejecutarMutacionAuditada(
        $conexion,
        'trimestres',
        'UPDATE',
        $idTrimestre,
        function () use ($conexion, $idTrimestre, $fechaInicio, $fechaFin, $estado): bool {
            $stmt = $conexion->prepare(
                'UPDATE trimestres SET fecha_inicio = ?, fecha_fin = ?, estado = ?
                 WHERE id_trimestre = ?'
            );
            $stmt->bind_param('sssi', $fechaInicio, $fechaFin, $estado, $idTrimestre);
            $stmt->execute();
            $stmt->close();
            return true;
        }
    );
    if ($actualizado === null) {
        respuestaJson(false, 'No se encontró el trimestre.', null, 404);
    }

    $mensaje = $estado === 'CERRADO'
        ? 'Trimestre cerrado. Las calificaciones quedan inmodificables (RNF-05).'
        : 'Trimestre reabierto correctamente.';

    respuestaJson(true, $mensaje);
} catch (mysqli_sql_exception $e) {
    error_log('Error al actualizar trimestre: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el trimestre.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar trimestre: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el trimestre.', null, 500);
} finally {
    $conexion->close();
}
