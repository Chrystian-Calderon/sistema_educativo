<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $id = (int) ($datos['id_asignacion'] ?? 0);
    $idMateria = (int) ($datos['id_materia'] ?? 0);
    $idDocente = (int) ($datos['id_docente'] ?? 0);
    $horas = (int) ($datos['horas_semanales'] ?? 2);

    if ($id <= 0 || $idMateria <= 0 || $idDocente <= 0) {
        respuestaJson(false, 'Complete los campos obligatorios.', null, 422);
    }
    if ($horas < 1 || $horas > 40) {
        respuestaJson(false, 'Las horas semanales deben estar entre 1 y 40.', null, 422);
    }

    $stmt = $conexion->prepare("SELECT id_docente FROM docentes WHERE id_docente = ? AND estado = 'ACTIVO'");
    $stmt->bind_param('i', $idDocente);
    $stmt->execute();
    $docenteOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if (!$docenteOk) {
        respuestaJson(false, 'El docente seleccionado no existe o no está ACTIVO.', null, 422);
    }

    // Materia única por paralelo (excluyendo la propia)
    $stmt = $conexion->prepare(
        'SELECT id_curso_paralelo FROM asignacion_materias WHERE id_asignacion = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $actual = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($actual === null) {
        respuestaJson(false, 'No se encontró la asignación.', null, 404);
    }

    $stmt = $conexion->prepare(
        'SELECT id_asignacion FROM asignacion_materias
         WHERE id_curso_paralelo = ? AND id_materia = ? AND id_asignacion <> ? LIMIT 1'
    );
    $stmt->bind_param('iii', $actual['id_curso_paralelo'], $idMateria, $id);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'La materia ya está asignada en ese curso-paralelo.', null, 422);
    }

    $actualizado = ejecutarMutacionAuditada($conexion, 'asignacion_materias', 'UPDATE', $id, function () use (
        $conexion, $idMateria, $idDocente, $horas, $id
    ): bool {
        $stmt = $conexion->prepare(
            'UPDATE asignacion_materias SET id_materia = ?, id_docente = ?, horas_semanales = ?
             WHERE id_asignacion = ?'
        );
        $stmt->bind_param('iiii', $idMateria, $idDocente, $horas, $id);
        $stmt->execute();
        $stmt->close();
        return true;
    });
    if ($actualizado === null) {
        respuestaJson(false, 'No se encontró la asignación.', null, 404);
    }

    respuestaJson(true, 'Asignación actualizada correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'La materia ya está asignada en ese curso-paralelo.', null, 422);
    }
    error_log('Error al actualizar asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la asignación.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar la asignación.', null, 500);
} finally {
    $conexion->close();
}
