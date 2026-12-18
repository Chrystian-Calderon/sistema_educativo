<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
require_once appPath('servidor/helpers/error_procedimiento.php');
require_once appPath('servidor/docente/helpers.php');

requiereRol(['DOCENTE'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];

    $idDocente = (int) (sesionColegio()['id_docente'] ?? 0);
    $idCriterio = (int) ($datos['id_criterio'] ?? 0);
    $nombre = trim($datos['nombre_actividad'] ?? '');
    $dimension = trim($datos['dimension'] ?? '');
    $puntajeMaximo = (float) ($datos['puntaje_maximo'] ?? 0);
    $ponderacion = (float) ($datos['ponderacion'] ?? 0);
    $fecha = trim($datos['fecha_evaluacion'] ?? '');

    if ($idCriterio <= 0) {
        respuestaJson(false, 'Identificador de criterio no válido.', null, 422);
    }
    if ($nombre === '' || mb_strlen($nombre) > 100) {
        respuestaJson(false, 'La actividad es obligatoria y no puede exceder 100 caracteres.', null, 422);
    }
    if ($puntajeMaximo <= 0 || $puntajeMaximo > 1000) {
        respuestaJson(false, 'El puntaje máximo debe ser mayor que 0.', null, 422);
    }
    if ($ponderacion <= 0 || $ponderacion > 100) {
        respuestaJson(false, 'La ponderación debe estar entre 0.01 y 100.', null, 422);
    }
    if ($fecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        respuestaJson(false, 'La fecha de evaluación no es válida (Use AAAA-MM-DD).', null, 422);
    }

    // Criterio actual + propiedad
    $stmt = $conexion->prepare(
        'SELECT ce.id_criterio, ce.id_asignacion, ce.id_trimestre, a.id_docente
         FROM criterios_evaluacion ce
         JOIN asignacion_materias a ON a.id_asignacion = ce.id_asignacion
         WHERE ce.id_criterio = ?'
    );
    $stmt->bind_param('i', $idCriterio);
    $stmt->execute();
    $actual = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($actual === null || (int) $actual['id_docente'] !== $idDocente) {
        respuestaJson(false, 'El criterio no existe o no le pertenece.', null, 404);
    }

    $idAsignacion = (int) $actual['id_asignacion'];
    $idTrimestre = (int) $actual['id_trimestre'];
    $fechaSql = $fecha !== '' ? $fecha : null;
    $stmt = $conexion->prepare('CALL sp_guardar_criterio(?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param(
        'iiiissdds',
        $idCriterio,
        $idDocente,
        $idAsignacion,
        $idTrimestre,
        $nombre,
        $dimension,
        $puntajeMaximo,
        $ponderacion,
        $fechaSql
    );
    $stmt->execute();
    $resultado = $stmt->get_result();
    $resultado->free();
    $stmt->close();

    respuestaJson(true, 'Criterio actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    error_log('Error al actualizar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el criterio.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el criterio.', null, 500);
} finally {
    $conexion->close();
}
