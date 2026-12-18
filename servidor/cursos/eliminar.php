<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($datos['id_curso_paralelo'] ?? 0);

    if ($id <= 0) {
        respuestaJson(false, 'Identificador de curso no válido.', null, 422);
    }

    $afectadas = ejecutarMutacionAuditada($conexion, 'cursos_paralelos', 'DELETE', $id, function () use ($conexion, $id): int {
        $stmt = $conexion->prepare('DELETE FROM cursos_paralelos WHERE id_curso_paralelo = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();
        return $afectadas;
    });

    if ($afectadas === null) {
        respuestaJson(false, 'No se encontró el curso a eliminar.', null, 404);
    }

    respuestaJson(true, 'Curso paralelo eliminado correctamente.');
} catch (mysqli_sql_exception $e) {
    $codigo = (int) $e->getCode();
    if ($codigo === 1451) {
        respuestaJson(false, 'No se puede eliminar: el curso tiene matrículas o asignaciones de materias.', null, 409);
    }
    error_log('Error al eliminar curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el curso.', null, 500);
} catch (Throwable $e) {
    error_log('Error al eliminar curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al eliminar el curso.', null, 500);
} finally {
    $conexion->close();
}
