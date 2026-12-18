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
    $idAsignacion = (int) ($datos['id_asignacion'] ?? 0);
    $idTrimestre = (int) ($datos['id_trimestre'] ?? 0);
    $nombre = trim($datos['nombre_actividad'] ?? '');
    $dimension = trim($datos['dimension'] ?? '');
    $puntajeMaximo = (float) ($datos['puntaje_maximo'] ?? 0);
    $ponderacion = (float) ($datos['ponderacion'] ?? 0);
    $fecha = trim($datos['fecha_evaluacion'] ?? '');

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

    $asignacion = docenteAsignacion($conexion, $idAsignacion, $idDocente);
    if ($asignacion === null) {
        respuestaJson(false, 'La asignación no existe o no le pertenece.', null, 404);
    }

    $fechaSql = $fecha !== '' ? $fecha : null;
    $stmt = $conexion->prepare('CALL sp_guardar_criterio(0, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param(
        'iiissdds',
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
    $id = (int) $resultado->fetch_assoc()['id_criterio'];
    $resultado->free();
    $stmt->close();

    respuestaJson(true, 'Criterio registrado correctamente.', ['id_criterio' => $id]);
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    if ((int) $e->getCode() === 1452) {
        respuestaJson(false, 'La asignación o el trimestre no existe.', null, 422);
    }
    error_log('Error al guardar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el criterio.', null, 500);
} catch (Throwable $e) {
    error_log('Error al guardar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar el criterio.', null, 500);
} finally {
    $conexion->close();
}
