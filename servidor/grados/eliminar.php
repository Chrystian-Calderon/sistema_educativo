<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_grado'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de grado no válido.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'grados', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM grados WHERE id_grado = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el grado a eliminar.', null, 404);
    }

    respuestaJson(true, 'Grado eliminado correctamente.');
} catch (mysqli_sql_exception $e) {
    $codigo = (int) $e->getCode();
    if ($codigo === 1451) {
        respuestaJson(false, 'No se puede eliminar: el grado tiene cursos paralelos asociados.', null, 409);
    }
    error_log('Error al eliminar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el grado.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el grado.', null, 500);
} finally {
    $conexion->close();
}
