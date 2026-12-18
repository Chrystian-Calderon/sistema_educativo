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
    $idCriterio = (int) ($datos['id_criterio'] ?? 0);
    $idDocente = (int) (sesionColegio()['id_docente'] ?? 0);

    if ($idCriterio <= 0) {
        respuestaJson(false, 'Identificador de criterio no válido.', null, 422);
    }

    $stmt = $conexion->prepare(
        'SELECT ce.id_asignacion, ce.id_trimestre
         FROM criterios_evaluacion ce
         JOIN asignacion_materias a ON a.id_asignacion = ce.id_asignacion
         WHERE ce.id_criterio = ? AND a.id_docente = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $idCriterio, $idDocente);
    $stmt->execute();
    $criterio = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($criterio === null) {
        respuestaJson(false, 'El criterio no existe o no le pertenece.', null, 404);
    }

    $idAsignacion = (int) $criterio['id_asignacion'];
    $idTrimestre = (int) $criterio['id_trimestre'];
    $conexion->begin_transaction();

    $stmt = $conexion->prepare(
        'SELECT id_asignacion FROM asignacion_materias
         WHERE id_asignacion = ? AND id_docente = ? FOR UPDATE'
    );
    $stmt->bind_param('ii', $idAsignacion, $idDocente);
    $stmt->execute();
    $asignacion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($asignacion === null) {
        $conexion->rollback();
        respuestaJson(false, 'El criterio no existe o no le pertenece.', null, 404);
    }

    $stmt = $conexion->prepare('SELECT estado FROM trimestres WHERE id_trimestre = ? FOR UPDATE');
    $stmt->bind_param('i', $idTrimestre);
    $stmt->execute();
    $trimestre = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($trimestre === null) {
        $conexion->rollback();
        respuestaJson(false, 'No se encontró el trimestre.', null, 404);
    }
    if ($trimestre['estado'] !== 'ABIERTO') {
        $conexion->rollback();
        respuestaJson(false, 'El trimestre está CERRADO; no se pueden modificar calificaciones.', null, 409);
    }
    if (notasPublicadasExisten($conexion, $idAsignacion, $idTrimestre)) {
        $conexion->rollback();
        respuestaJson(false, 'Hay notas publicadas; los criterios no pueden modificarse.', null, 409);
    }

    $eliminado = ejecutarMutacionAuditada($conexion, 'criterios_evaluacion', 'DELETE', $idCriterio, function () use ($conexion, $idCriterio): bool {
        $stmt = $conexion->prepare('DELETE FROM criterios_evaluacion WHERE id_criterio = ?');
        $stmt->bind_param('i', $idCriterio);
        $stmt->execute();
        $stmt->close();
        return true;
    }, true);
    if ($eliminado === null) {
        $conexion->rollback();
        respuestaJson(false, 'El criterio no existe o no le pertenece.', null, 404);
    }
    $conexion->commit();

    respuestaJson(true, 'Criterio eliminado correctamente (incluidas sus calificaciones granulares).');
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al eliminar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el criterio.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al eliminar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el criterio.', null, 500);
} finally {
    $conexion->close();
}
