<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $ci = trim($datos['ci'] ?? '');
    $nombres = trim($datos['nombres'] ?? '');
    $apellidoPaterno = trim($datos['apellido_paterno'] ?? '');
    $apellidoMaterno = trim($datos['apellido_materno'] ?? '');
    $telefonoPrincipal = trim($datos['telefono_principal'] ?? '');
    $telefonoSecundario = trim($datos['telefono_secundario'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $ocupacion = trim($datos['ocupacion'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');

    if ($ci === '' || $nombres === '' || $apellidoPaterno === '' || $telefonoPrincipal === '') {
        respuestaJson(false, 'Complete los campos obligatorios (CI, nombres, apellido paterno y teléfono principal).', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_tutor FROM tutores WHERE ci = ? LIMIT 1');
    $stmt->bind_param('s', $ci);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'Ya existe un tutor con el CI ' . $ci . '.', null, 422);
    }

    $id = ejecutarMutacionAuditada($conexion, 'tutores', 'INSERT', null, function () use (
        $conexion, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $telefonoPrincipal, $telefonoSecundario, $correo, $ocupacion, $direccion
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO tutores (ci, nombres, apellido_paterno, apellido_materno,
             telefono_principal, telefono_secundario, correo, ocupacion, direccion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'sssssssss',
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $telefonoPrincipal,
            $telefonoSecundario,
            $correo,
            $ocupacion,
            $direccion
        );
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Tutor registrado correctamente.', ['id_tutor' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe un tutor con ese CI.', null, 422);
    }
    error_log('Error al registrar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el tutor.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el tutor.', null, 500);
} finally {
    $conexion->close();
}
