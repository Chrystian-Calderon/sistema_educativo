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
    $nombre = trim($datos['nombre'] ?? '');

    if ($id <= 0 || $nombre === '') {
        respuestaJson(false, 'Complete los campos obligatorios.', null, 422);
    }

    if (mb_strlen($nombre) > 50) {
        respuestaJson(false, 'El nombre no puede exceder 50 caracteres.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM niveles WHERE nombre = ? AND id_nivel <> ?');
    $stmt->bind_param('si', $nombre, $id);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe otro nivel con ese nombre.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'niveles', 'UPDATE', $id, function () use ($conexion, $nombre, $id): int {
        $stmt = $conexion->prepare('UPDATE niveles SET nombre = ? WHERE id_nivel = ?');
        $stmt->bind_param('si', $nombre, $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el nivel a actualizar.', null, 404);
    }

    respuestaJson(true, 'Nivel actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe otro nivel con ese nombre.', null, 422);
    }
    error_log('Error al actualizar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el nivel.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el nivel.', null, 500);
} finally {
    $conexion->close();
}
