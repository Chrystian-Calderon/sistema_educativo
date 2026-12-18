<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_asignacion'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de asignación no válido.', null, 422);
    }

    // Advertencia: CASCADE borra criterios y notas de esa asignación
    $stmt = $conexion->prepare(
        'SELECT
            (SELECT COUNT(*) FROM criterios_evaluacion WHERE id_asignacion = ?) AS criterios,
            (SELECT COUNT(*) FROM notas_trimestrales WHERE id_asignacion = ?) AS notas'
    );
    $stmt->bind_param('ii', $id, $id);
    $stmt->execute();
    $conteo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $afectadas = ejecutarMutacionAuditada($conexion, 'asignacion_materias', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM asignacion_materias WHERE id_asignacion = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró la asignación a eliminar.', null, 404);
    }

    $extra = '';
    if ((int) $conteo['criterios'] > 0 || (int) $conteo['notas'] > 0) {
        $extra = ' Se eliminaron también sus criterios y calificaciones asociadas.';
    }

    respuestaJson(true, 'Asignación eliminada correctamente.' . $extra);
} catch (mysqli_sql_exception $e) {
    error_log('Error al eliminar asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la asignación.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la asignación.', null, 500);
} finally {
    $conexion->close();
}
