<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $idCurso = (int) ($datos['id_curso_paralelo'] ?? 0);
    $idMateria = (int) ($datos['id_materia'] ?? 0);
    $idDocente = (int) ($datos['id_docente'] ?? 0);
    $horas = (int) ($datos['horas_semanales'] ?? 2);

    if ($idCurso <= 0 || $idMateria <= 0 || $idDocente <= 0) {
        respuestaJson(false, 'Seleccione curso, materia y docente.', null, 422);
    }
    if ($horas < 1 || $horas > 40) {
        respuestaJson(false, 'Las horas semanales deben estar entre 1 y 40.', null, 422);
    }

    // Validar existencias
    $stmt = $conexion->prepare('SELECT id_materia FROM materias WHERE id_materia = ?');
    $stmt->bind_param('i', $idMateria);
    $stmt->execute();
    $materiaOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    $stmt = $conexion->prepare("SELECT id_docente FROM docentes WHERE id_docente = ? AND estado = 'ACTIVO'");
    $stmt->bind_param('i', $idDocente);
    $stmt->execute();
    $docenteOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    $stmt = $conexion->prepare('SELECT id_curso_paralelo FROM cursos_paralelos WHERE id_curso_paralelo = ?');
    $stmt->bind_param('i', $idCurso);
    $stmt->execute();
    $cursoOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$materiaOk) {
        respuestaJson(false, 'La materia seleccionada no existe.', null, 422);
    }
    if (!$docenteOk) {
        respuestaJson(false, 'El docente seleccionado no existe o no está ACTIVO.', null, 422);
    }
    if (!$cursoOk) {
        respuestaJson(false, 'El curso-paralelo no existe.', null, 422);
    }

    // Una materia una sola vez por paralelo (uk_curso_materia / RF-06)
    $stmt = $conexion->prepare(
        'SELECT id_asignacion FROM asignacion_materias WHERE id_curso_paralelo = ? AND id_materia = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $idCurso, $idMateria);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($dup !== null) {
        respuestaJson(false, 'La materia ya está asignada en ese curso-paralelo.', null, 422);
    }

    $id = ejecutarMutacionAuditada($conexion, 'asignacion_materias', 'INSERT', null, function () use (
        $conexion, $idCurso, $idMateria, $idDocente, $horas
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO asignacion_materias (id_curso_paralelo, id_materia, id_docente, horas_semanales)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('iiii', $idCurso, $idMateria, $idDocente, $horas);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Asignación registrada correctamente.', ['id_asignacion' => (int) $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'La materia ya está asignada en ese curso-paralelo.', null, 422);
    }
    error_log('Error al crear asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la asignación.', null, 500);
} catch (Throwable $e) {
    error_log('Error al crear asignación: ' . $e->getMessage());
    respuestaJson(false, 'Error al registrar la asignación.', null, 500);
} finally {
    $conexion->close();
}
