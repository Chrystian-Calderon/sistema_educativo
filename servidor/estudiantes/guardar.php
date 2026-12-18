<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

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

    if ($ci === '' || $nombres === '' || $apellidoPaterno === '' || $fechaNacimiento === '') {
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

    // Verificación por CI o RUDE (CU-02 paso 1)
    if ($ci !== '') {
        $stmt = $conexion->prepare('SELECT id_estudiante, ci, codigo_rude FROM estudiantes WHERE ci = ? LIMIT 1');
        $stmt->bind_param('s', $ci);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Ya existe un estudiante con el CI ' . $ci . ' (RUDE: ' . ($dup['codigo_rude'] ?? '—') . ').', null, 422);
        }
    }
    if ($codigoRude !== '') {
        $stmt = $conexion->prepare('SELECT id_estudiante FROM estudiantes WHERE codigo_rude = ? LIMIT 1');
        $stmt->bind_param('s', $codigoRude);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup !== null) {
            respuestaJson(false, 'Ya existe un estudiante con el código RUDE ' . $codigoRude . '.', null, 422);
        }
    }

    $id = ejecutarMutacionAuditada($conexion, 'estudiantes', 'INSERT', null, function () use (
        $conexion, $codigoRude, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $fechaNacimiento, $genero, $direccion, $telefonoEmergencia, $estado
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO estudiantes
             (codigo_rude, ci, nombres, apellido_paterno, apellido_materno, fecha_nacimiento, genero,
              direccion, telefono_emergencia, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssssssssss',
            $codigoRude,
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $fechaNacimiento,
            $genero,
            $direccion,
            $telefonoEmergencia,
            $estado
        );
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Estudiante registrado correctamente.', ['id_estudiante' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe un estudiante con ese CI o código RUDE.', null, 422);
    }
    error_log('Error al registrar estudiante: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el estudiante.', null, 500);
} catch (Throwable $e) {
    error_log('Error al registrar estudiante: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el estudiante.', null, 500);
} finally {
    $conexion->close();
}
