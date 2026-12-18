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

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de matrícula no válido.', null, 422);
    }

    // No eliminar si ya tiene calificaciones (protege el historial)
    $stmt = $conexion->prepare(
        'SELECT
            (SELECT COUNT(*) FROM notas_trimestrales WHERE id_matricula = ?) AS notas,
            (SELECT COUNT(*) FROM detalle_notas WHERE id_matricula = ?) AS detalles'
    );
    $stmt->bind_param('ii', $id, $id);
    $stmt->execute();
    $conteo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ((int) $conteo['notas'] > 0 || (int) $conteo['detalles'] > 0) {
        respuestaJson(false, 'No se puede eliminar: la matrícula ya tiene calificaciones registradas. Cambie el estado a ABANDONO.', null, 409);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'matriculas', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM matriculas WHERE id_matricula = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró la matrícula a eliminar.', null, 404);
    }

    respuestaJson(true, 'Matrícula eliminada correctamente.');
} catch (mysqli_sql_exception $e) {
    error_log('Error al eliminar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la matrícula.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar matrícula: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la matrícula.', null, 500);
} finally {
    $conexion->close();
}
