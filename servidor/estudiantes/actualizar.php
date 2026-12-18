<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $id = (int) ($datos['id_estudiante'] ?? 0);
    $codigoRude = trim($datos['codigo_rude'] ?? '');
    $ci = trim($datos['ci'] ?? '');
    $nombres = trim($datos['nombres'] ?? '');
    $apellidoPaterno = trim($datos['apellido_paterno'] ?? '');
    $apellidoMaterno = trim($datos['apellido_materno'] ?? '');
    $fechaNacimiento = trim($datos['fecha_nacimiento'] ?? '');
    $genero = trim($datos['genero'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');
    $telefonoEmergencia = trim($datos['telefono_emergencia'] ?? '');
    $estado = trim($datos['estado'] ?? 'ACTIVO');

    if ($id <= 0 || $ci === '' || $nombres === '' || $apellidoPaterno === '' || $fechaNacimiento === '') {
        respuestaJson(false, 'Complete los campos obligatorios (CI, nombres, apellido paterno y fecha de nacimiento).', null, 422);
    }
    if (!in_array($genero, ['M', 'F', 'OTRO'], true)) {
        respuestaJson(false, 'Seleccione un género válido.', null, 422);
    }
    if (!in_array($estado, ['ACTIVO', 'RETIRADO', 'GRADUADO', 'SUSPENDIDO'], true)) {
        $estado = 'ACTIVO';
    }
    if (DateTime::createFromFormat('Y-m-d', $fechaNacimiento) === false) {
        respuestaJson(false, 'La fecha de nacimiento no es válida.', null, 422);
    }

    if ($ci !== '') {
        $stmt = $conexion->prepare('SELECT id_estudiante FROM estudiantes WHERE ci = ? AND id_estudiante <> ? LIMIT 1');
        $stmt->bind_param('si', $ci, $id);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Otro estudiante ya tiene ese CI.', null, 422);
        }
    }
    if ($codigoRude !== '') {
        $stmt = $conexion->prepare('SELECT id_estudiante FROM estudiantes WHERE codigo_rude = ? AND id_estudiante <> ? LIMIT 1');
        $stmt->bind_param('si', $codigoRude, $id);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Otro estudiante ya tiene ese código RUDE.', null, 422);
        }
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'estudiantes', 'UPDATE', $id, function () use (
        $conexion, $codigoRude, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $fechaNacimiento, $genero, $direccion, $telefonoEmergencia, $estado, $id
    ): int {
        $stmt = $conexion->prepare(
            'UPDATE estudiantes SET codigo_rude = ?, ci = ?, nombres = ?, apellido_paterno = ?, apellido_materno = ?,
             fecha_nacimiento = ?, genero = ?, direccion = ?, telefono_emergencia = ?, estado = ?
             WHERE id_estudiante = ?'
        );
        $stmt->bind_param(
            'ssssssssssi',
            $codigoRude,
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $fechaNacimiento,
            $genero,
            $direccion,
            $telefonoEmergencia,
            $estado,
            $id
        );
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el estudiante a actualizar.', null, 404);
    }

    respuestaJson(true, 'Estudiante actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe un estudiante con ese CI o código RUDE.', null, 422);
    }
    error_log('Error al actualizar estudiante: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el estudiante.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar estudiante: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el estudiante.', null, 500);
} finally {
    $conexion->close();
}
