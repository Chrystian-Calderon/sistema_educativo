<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $codigo = trim($datos['codigo'] ?? '');
    $nombre = trim($datos['nombre'] ?? '');
    $area = trim($datos['area'] ?? '');

    if ($nombre === '') {
        respuestaJson(false, 'El nombre de la materia es obligatorio.', null, 422);
    }
    if (mb_strlen($nombre) > 100) {
        respuestaJson(false, 'El nombre no puede exceder 100 caracteres.', null, 422);
    }

    if ($codigo !== '') {
        $stmt = $conexion->prepare('SELECT id_materia FROM materias WHERE codigo = ? LIMIT 1');
        $stmt->bind_param('s', $codigo);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Ya existe una materia con el código ' . $codigo . '.', null, 422);
        }
    }

    $id = ejecutarMutacionAuditada($conexion, 'materias', 'INSERT', null, function () use ($conexion, $codigo, $nombre, $area): int {
        $stmt = $conexion->prepare('INSERT INTO materias (codigo, nombre, area) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $codigo, $nombre, $area);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Materia registrada correctamente.', ['id_materia' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe una materia con ese código.', null, 422);
    }
    error_log('Error al registrar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la materia.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar materia: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la materia.', null, 500);
} finally {
    $conexion->close();
}
