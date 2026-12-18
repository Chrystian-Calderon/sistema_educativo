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
    $idGrado = (int) ($datos['id_grado'] ?? 0);
    $paralelo = trim($datos['paralelo'] ?? '');
    $turno = trim($datos['turno'] ?? 'MANANA');
    $cupo = (int) ($datos['cupo_maximo'] ?? 35);

    if ($id <= 0 || $idGrado <= 0) {
        respuestaJson(false, 'Complete los campos obligatorios.', null, 422);
    }
    if (!in_array($paralelo, ['A', 'B', 'C', 'D'], true)) {
        respuestaJson(false, 'El paralelo debe ser A, B, C o D.', null, 422);
    }
    if (!in_array($turno, ['MANANA', 'TARDE', 'NOCHE'], true)) {
        respuestaJson(false, 'El turno debe ser MAÑANA, TARDE o NOCHE.', null, 422);
    }
    if ($cupo < 1 || $cupo > 200) {
        respuestaJson(false, 'El cupo máximo debe estar entre 1 y 200.', null, 422);
    }

    // No bajar el cupo por debajo de matrículas existentes
    $stmt = $conexion->prepare('SELECT id_gestion FROM cursos_paralelos WHERE id_curso_paralelo = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $curso = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($curso === null) {
        respuestaJson(false, 'No se encontró el curso a actualizar.', null, 404);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM matriculas WHERE id_curso_paralelo = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $matriculados = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    if ($cupo < $matriculados) {
        respuestaJson(false, "No puede reducir el cupo a {$cupo}: ya hay {$matriculados} estudiante(s) matriculado(s).", null, 422);
    }

    $idGestion = (int) $curso['id_gestion'];

    $stmt = $conexion->prepare(
        'SELECT COUNT(*) AS n FROM cursos_paralelos
         WHERE id_gestion = ? AND id_grado = ? AND paralelo = ? AND turno = ? AND id_curso_paralelo <> ?'
    );
    $stmt->bind_param('iissi', $idGestion, $idGrado, $paralelo, $turno, $id);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe ese paralelo/turno para el grado en esta gestión.', null, 422);
    }

    $actualizado = ejecutarMutacionAuditada($conexion, 'cursos_paralelos', 'UPDATE', $id, function () use ($conexion, $idGrado, $paralelo, $turno, $cupo, $id): bool {
        $stmt = $conexion->prepare(
            'UPDATE cursos_paralelos SET id_grado = ?, paralelo = ?, turno = ?, cupo_maximo = ?
             WHERE id_curso_paralelo = ?'
        );
        $stmt->bind_param('iissi', $idGrado, $paralelo, $turno, $cupo, $id);
        $stmt->execute();
        $stmt->close();
        return true;
    });
    if ($actualizado === null) {
        respuestaJson(false, 'No se encontró el curso a actualizar.', null, 404);
    }

    respuestaJson(true, 'Curso paralelo actualizado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe ese paralelo/turno para el grado en esta gestión.', null, 422);
    }
    error_log('Error al actualizar curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el curso.', null, 500);
} catch (Throwable $e) {
    error_log('Error al actualizar curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al actualizar el curso.', null, 500);
} finally {
    $conexion->close();
}
