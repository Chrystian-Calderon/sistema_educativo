<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_materia'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de materia no válido.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'materias', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM materias WHERE id_materia = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró la materia a eliminar.', null, 404);
    }

    respuestaJson(true, 'Materia eliminada correctamente.');
} catch (mysqli_sql_exception $e) {
    $codigo = (int) $e->getCode();
    if ($codigo === 1451) {
        respuestaJson(false, 'No se puede eliminar: la materia tiene asignaciones en cursos. Desasígnela primero.', null, 409);
    }
    error_log('Error al eliminar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la materia.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar la materia.', null, 500);
} finally {
    $conexion->close();
}
