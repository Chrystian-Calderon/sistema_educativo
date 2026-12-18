<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $id = (int) ($datos['id_tutor'] ?? 0);
    $ci = trim($datos['ci'] ?? '');
    $nombres = trim($datos['nombres'] ?? '');
    $apellidoPaterno = trim($datos['apellido_paterno'] ?? '');
    $apellidoMaterno = trim($datos['apellido_materno'] ?? '');
    $telefonoPrincipal = trim($datos['telefono_principal'] ?? '');
    $telefonoSecundario = trim($datos['telefono_secundario'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $ocupacion = trim($datos['ocupacion'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');

    if ($id <= 0 || $ci === '' || $nombres === '' || $apellidoPaterno === '' || $telefonoPrincipal === '') {
        respuestaJson(false, 'Complete los campos obligatorios (CI, nombres, apellido paterno y teléfono principal).', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_tutor FROM tutores WHERE ci = ? AND id_tutor <> ? LIMIT 1');
    $stmt->bind_param('si', $ci, $id);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'Otro tutor ya tiene ese CI.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'tutores', 'UPDATE', $id, function () use (
        $conexion, $ci, $nombres, $apellidoPaterno, $apellidoMaterno,
        $telefonoPrincipal, $telefonoSecundario, $correo, $ocupacion, $direccion, $id
    ): int {
        $stmt = $conexion->prepare(
            'UPDATE tutores SET ci = ?, nombres = ?, apellido_paterno = ?, apellido_materno = ?,
             telefono_principal = ?, telefono_secundario = ?, correo = ?, ocupacion = ?, direccion = ?
             WHERE id_tutor = ?'
        );
        $stmt->bind_param(
            'sssssssssi',
            $ci,
            $nombres,
            $apellidoPaterno,
            $apellidoMaterno,
            $telefonoPrincipal,
            $telefonoSecundario,
            $correo,
            $ocupacion,
            $direccion,
            $id
        );
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el tutor a actualizar.', null, 404);
    }

    respuestaJson(true, 'Tutor actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Otro tutor ya tiene ese CI.', null, 422);
    }
    error_log('Error al actualizar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el tutor.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el tutor.', null, 500);
} finally {
    $conexion->close();
}
