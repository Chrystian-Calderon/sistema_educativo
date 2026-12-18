<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $nombre = trim($datos['nombre'] ?? '');

    if ($nombre === '') {
        respuestaJson(false, 'El nombre del nivel es obligatorio.', null, 422);
    }

    if (mb_strlen($nombre) > 50) {
        respuestaJson(false, 'El nombre no puede exceder 50 caracteres.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM niveles WHERE nombre = ?');
    $stmt->bind_param('s', $nombre);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe un nivel con ese nombre.', null, 422);
    }

    $id = ejecutarMutacionAuditada($conexion, 'niveles', 'INSERT', null, function () use ($conexion, $nombre): int {
        $stmt = $conexion->prepare('INSERT INTO niveles (nombre) VALUES (?)');
        $stmt->bind_param('s', $nombre);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Nivel registrado correctamente.', ['id_nivel' => $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe un nivel con ese nombre.', null, 422);
    }
    error_log('Error al registrar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el nivel.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar nivel: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el nivel.', null, 500);
} finally {
    $conexion->close();
}
