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
    $codigo = trim($datos['codigo'] ?? '');
    $nombre = trim($datos['nombre'] ?? '');
    $area = trim($datos['area'] ?? '');

    if ($id <= 0 || $nombre === '') {
        respuestaJson(false, 'Complete los campos obligatorios.', null, 422);
    }

    if ($codigo !== '') {
        $stmt = $conexion->prepare('SELECT id_materia FROM materias WHERE codigo = ? AND id_materia <> ? LIMIT 1');
        $stmt->bind_param('si', $codigo, $id);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Otra materia ya tiene ese código.', null, 422);
        }
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'materias', 'UPDATE', $id, function () use ($conexion, $codigo, $nombre, $area, $id): int {
        $stmt = $conexion->prepare('UPDATE materias SET codigo = ?, nombre = ?, area = ? WHERE id_materia = ?');
        $stmt->bind_param('sssi', $codigo, $nombre, $area, $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró la materia a actualizar.', null, 404);
    }

    respuestaJson(true, 'Materia actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Otra materia ya tiene ese código.', null, 422);
    }
    error_log('Error al actualizar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la materia.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la materia.', null, 500);
} finally {
    $conexion->close();
}
