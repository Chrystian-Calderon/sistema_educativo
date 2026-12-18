<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $id = (int) ($datos['id_docente'] ?? 0);
    $ci = trim($datos['ci'] ?? '');
    $nombres = trim($datos['nombres'] ?? '');
    $apellidoPaterno = trim($datos['apellido_paterno'] ?? '');
    $apellidoMaterno = trim($datos['apellido_materno'] ?? '');
    $especialidad = trim($datos['especialidad'] ?? '');
    $telefono = trim($datos['telefono'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $estado = trim($datos['estado'] ?? 'ACTIVO');
    $fechaContratacion = trim($datos['fecha_contratacion'] ?? '');

    if ($id <= 0 || $ci === '' || $nombres === '' || $apellidoPaterno === '' || $telefono === '') {
        respuestaJson(false, 'Complete los campos obligatorios (CI, nombres, apellido paterno y teléfono).', null, 422);
    }
    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $estado = 'ACTIVO';
    }
    if ($fechaContratacion !== '' && DateTime::createFromFormat('Y-m-d', $fechaContratacion) === false) {
        respuestaJson(false, 'La fecha de contratación no es válida.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_docente FROM docentes WHERE ci = ? AND id_docente <> ? LIMIT 1');
    $stmt->bind_param('si', $ci, $id);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'Otro docente ya tiene ese CI.', null, 422);
    }

    if ($correo !== '') {
        $stmt = $conexion->prepare('SELECT id_docente FROM docentes WHERE correo = ? AND id_docente <> ? LIMIT 1');
        $stmt->bind_param('si', $correo, $id);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Otro docente ya tiene ese correo.', null, 422);
        }
    }

    $fecha = $fechaContratacion !== '' ? $fechaContratacion : null;

    $actualizado = ejecutarMutacionAuditada($conexion, 'docentes', 'UPDATE', $id, function () use (
        $conexion, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $especialidad, $telefono, $correo, $estado, $fecha, $id
    ): bool {
        $stmt = $conexion->prepare(
            'UPDATE docentes SET ci = ?, nombres = ?, apellido_paterno = ?, apellido_materno = ?, especialidad = ?,
             telefono = ?, correo = ?, estado = ?, fecha_contratacion = ? WHERE id_docente = ?'
        );
        $stmt->bind_param(
            'sssssssssi',
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $especialidad,
            $telefono,
            $correo,
            $estado,
            $fecha,
            $id
        );
        $stmt->execute();
        $stmt->close();
        return true;
    });
    if ($actualizado === null) {
        respuestaJson(false, 'No se encontró el docente a actualizar.', null, 404);
    }

    respuestaJson(true, 'Docente actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Otro docente ya tiene ese CI o correo.', null, 422);
    }
    error_log('Error al actualizar docente: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el docente.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar docente: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el docente.', null, 500);
} finally {
    $conexion->close();
}
