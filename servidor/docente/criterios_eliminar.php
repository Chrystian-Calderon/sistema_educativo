<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
require_once appPath('servidor/helpers/error_procedimiento.php');

requiereRol(['DOCENTE'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    $idCriterio = (int) ($datos['id_criterio'] ?? 0);
    $idDocente = (int) (sesionColegio()['id_docente'] ?? 0);

    if ($idCriterio <= 0) {
        respuestaJson(false, 'Identificador de criterio no válido.', null, 422);
    }

    $stmt = $conexion->prepare('CALL sp_eliminar_criterio(?, ?)');
    $stmt->bind_param('ii', $idCriterio, $idDocente);
    $stmt->execute();
    $stmt->close();

    respuestaJson(true, 'Criterio eliminado correctamente (incluidas sus calificaciones granulares).');
} catch (mysqli_sql_exception $e) {
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    error_log('Error al eliminar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el criterio.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar criterio: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el criterio.', null, 500);
} finally {
    $conexion->close();
}
