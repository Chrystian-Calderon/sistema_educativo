<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_tutor'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de tutor no válido.', null, 422);
    }

    // estudiante_tutor se elimina en cascada (ON DELETE CASCADE)
    $afectadas = ejecutarMutacionAuditada($conexion, 'tutores', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM tutores WHERE id_tutor = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el tutor a eliminar.', null, 404);
    }

    respuestaJson(true, 'Tutor eliminado correctamente (se desvinculó de sus estudiantes).');
} catch (mysqli_sql_exception $e) {
    error_log('Error al eliminar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el tutor.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el tutor.', null, 500);
} finally {
    $conexion->close();
}
