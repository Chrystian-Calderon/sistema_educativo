<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();
$bloqueoGestionActiva = false;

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

    $stmt = $conexion->prepare("SELECT GET_LOCK('colegio_gestion_activa', 10) AS adquirido");
    $stmt->execute();
    $bloqueo = (int) $stmt->get_result()->fetch_assoc()['adquirido'];
    $stmt->close();
    if ($bloqueo !== 1) {
        respuestaJson(false, 'No se pudo completar la operación concurrente. Inténtelo nuevamente.', null, 409);
    }
    $bloqueoGestionActiva = true;

    $conexion->begin_transaction();
    $stmt = $conexion->prepare('SELECT id_gestion FROM gestiones WHERE id_gestion = ? LIMIT 1 FOR UPDATE');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $gestion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($gestion === null) {
        $conexion->rollback();
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
        $bloqueoGestionActiva = false;
        respuestaJson(false, 'No se encontró la gestión.', null, 404);
    }

    $stmt = $conexion->prepare(
        "SELECT id_gestion FROM gestiones
         WHERE estado = 'ACTIVA' AND id_gestion <> ? LIMIT 1 FOR UPDATE"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $otraGestionActiva = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($estado === 'ACTIVA' && $otraGestionActiva !== null) {
        $conexion->rollback();
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
        $bloqueoGestionActiva = false;
        respuestaJson(false, 'Ya existe otra gestión ACTIVA.', null, 422);
    }

    $actualizada = ejecutarMutacionAuditada($conexion, 'gestiones', 'UPDATE', $id, function () use (
        $conexion, $anio, $fechaInicio, $fechaFin, $estado, $id
    ): bool {
        $stmt = $conexion->prepare(
            'UPDATE gestiones
             SET anio = ?, fecha_inicio = ?, fecha_fin = ?, estado = ?
             WHERE id_gestion = ?'
        );
        $stmt->bind_param('isssi', $anio, $fechaInicio, $fechaFin, $estado, $id);
        $stmt->execute();
        $stmt->close();
        return true;
    }, true);
    if ($actualizada === null) {
        $conexion->rollback();
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
        $bloqueoGestionActiva = false;
        respuestaJson(false, 'No se encontró la gestión.', null, 404);
    }

    $conexion->commit();
    $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    $bloqueoGestionActiva = false;

    respuestaJson(true, 'Gestión actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ($bloqueoGestionActiva) {
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe una gestión para ese año.', null, 422);
    }
    error_log('Error al actualizar gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la gestión.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ($bloqueoGestionActiva) {
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    }
    error_log('Error al actualizar gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la gestión.', null, 500);
} finally {
    $conexion->close();
}
