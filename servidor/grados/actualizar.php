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
    $idNivel = (int) ($datos['id_nivel'] ?? 0);
    $nombre = trim($datos['nombre'] ?? '');
    $orden = (int) ($datos['orden'] ?? 0);

    if ($id <= 0 || $idNivel <= 0 || $nombre === '' || $orden < 1) {
        respuestaJson(false, 'Complete los campos obligatorios (nivel, nombre y orden).', null, 422);
    }

    if (mb_strlen($nombre) > 50) {
        respuestaJson(false, 'El nombre no puede exceder 50 caracteres.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM grados WHERE id_nivel = ? AND nombre = ? AND id_grado <> ?');
    $stmt->bind_param('isi', $idNivel, $nombre, $id);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe otro grado con ese nombre en el nivel seleccionado.', null, 422);
    }

    $stmt = $conexion->prepare('UPDATE grados SET id_nivel = ?, nombre = ?, orden = ? WHERE id_grado = ?');
    $stmt->bind_param('isii', $idNivel, $nombre, $orden, $id);
    $stmt->execute();
    $afectadas = $stmt->affected_rows;
    $stmt->close();

    if ($afectadas <= 0) {
        // Puede ser 0 si no hubo cambios reales; verificar existencia
        $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM grados WHERE id_grado = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $existeReg = (int) $stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        if ($existeReg === 0) {
            respuestaJson(false, 'No se encontró el grado a actualizar.', null, 404);
        }
    }

    respuestaJson(true, 'Grado actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    error_log('Error al actualizar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el grado.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el grado.', null, 500);
} finally {
    $conexion->close();
}
