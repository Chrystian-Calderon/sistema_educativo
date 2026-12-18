<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_nivel'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de nivel no válido.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'niveles', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM niveles WHERE id_nivel = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el nivel a eliminar.', null, 404);
    }

    respuestaJson(true, 'Nivel eliminado correctamente.');
} catch (mysqli_sql_exception $e) {
    $codigo = (int) $e->getCode();
    if ($codigo === 1451) {
        respuestaJson(false, 'No se puede eliminar: el nivel tiene grados asociados.', null, 409);
    }
    error_log('Error al eliminar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el nivel.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el nivel.', null, 500);
} finally {
    $conexion->close();
}
