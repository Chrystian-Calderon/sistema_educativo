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
    $especialidad = trim($datos['especialidad'] ?? '');
    $telefono = trim($datos['telefono'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $estado = trim($datos['estado'] ?? 'ACTIVO');
    $fechaContratacion = trim($datos['fecha_contratacion'] ?? '');

    if ($ci === '' || $nombres === '' || $apellidoPaterno === '' || $telefono === '') {
        respuestaJson(false, 'Complete los campos obligatorios (CI, nombres, apellido paterno y teléfono).', null, 422);
    }
    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $estado = 'ACTIVO';
    }
    if ($fechaContratacion !== '' && DateTime::createFromFormat('Y-m-d', $fechaContratacion) === false) {
        respuestaJson(false, 'La fecha de contratación no es válida.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_docente FROM docentes WHERE ci = ? LIMIT 1');
    $stmt->bind_param('s', $ci);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'Ya existe un docente con el CI ' . $ci . '.', null, 422);
    }

    if ($correo !== '') {
        $stmt = $conexion->prepare('SELECT id_docente FROM docentes WHERE correo = ? LIMIT 1');
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Ya existe un docente con ese correo.', null, 422);
        }
    }

    $fecha = $fechaContratacion !== '' ? $fechaContratacion : null;

    $id = ejecutarMutacionAuditada($conexion, 'docentes', 'INSERT', null, function () use (
        $conexion, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $especialidad, $telefono, $correo, $estado, $fecha
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO docentes (ci, nombres, apellido_paterno, apellido_materno, especialidad,
             telefono, correo, estado, fecha_contratacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'sssssssss',
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $especialidad,
            $telefono,
            $correo,
            $estado,
            $fecha
        );
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Docente registrado correctamente.', ['id_docente' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe un docente con ese CI o correo.', null, 422);
    }
    error_log('Error al registrar docente: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el docente.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar docente: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el docente.', null, 500);
} finally {
    $conexion->close();
}
