<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $idNivel = (int) ($datos['id_nivel'] ?? 0);
    $nombre = trim($datos['nombre'] ?? '');
    $orden = (int) ($datos['orden'] ?? 0);

    if ($idNivel <= 0 || $nombre === '' || $orden < 1) {
        respuestaJson(false, 'Complete los campos obligatorios (nivel, nombre y orden).', null, 422);
    }

    if (mb_strlen($nombre) > 50) {
        respuestaJson(false, 'El nombre no puede exceder 50 caracteres.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_nivel FROM niveles WHERE id_nivel = ?');
    $stmt->bind_param('i', $idNivel);
    $stmt->execute();
    $nivelOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if (!$nivelOk) {
        respuestaJson(false, 'El nivel seleccionado no existe.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM grados WHERE id_nivel = ? AND nombre = ?');
    $stmt->bind_param('is', $idNivel, $nombre);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe un grado con ese nombre en el nivel seleccionado.', null, 422);
    }

    $id = ejecutarMutacionAuditada($conexion, 'grados', 'INSERT', null, function () use ($conexion, $idNivel, $nombre, $orden): int {
        $stmt = $conexion->prepare('INSERT INTO grados (id_nivel, nombre, orden) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $idNivel, $nombre, $orden);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Grado registrado correctamente.', ['id_grado' => $id]);
} catch (mysqli_sql_exception $e) {
    error_log('Error al registrar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el grado.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar grado: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el grado.', null, 500);
} finally {
    $conexion->close();
}
