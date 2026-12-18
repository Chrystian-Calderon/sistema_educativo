<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $idEstudiante = (int) ($datos['id_estudiante'] ?? 0);
    $idTutor = (int) ($datos['id_tutor'] ?? 0);

    if ($idEstudiante <= 0 || $idTutor <= 0) {
        respuestaJson(false, 'Identificadores no válidos.', null, 422);
    }

    $stmt = $conexion->prepare(
        'SELECT es_contacto_principal FROM estudiante_tutor
         WHERE id_estudiante = ? AND id_tutor = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $idEstudiante, $idTutor);
    $stmt->execute();
    $vinculo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($vinculo === null) {
        respuestaJson(false, 'No se encontró el vínculo a desvincular.', null, 404);
    }

    $conexion->begin_transaction();
    try {
        ejecutarMutacionAuditada(
            $conexion,
            'estudiante_tutor',
            'DELETE',
            ['id_estudiante' => $idEstudiante, 'id_tutor' => $idTutor],
            function () use ($conexion, $idEstudiante, $idTutor): bool {
                $stmt = $conexion->prepare(
                    'DELETE FROM estudiante_tutor WHERE id_estudiante = ? AND id_tutor = ?'
                );
                $stmt->bind_param('ii', $idEstudiante, $idTutor);
                $stmt->execute();
                $stmt->close();
                return true;
            },
            true
        );

        if ((int) $vinculo['es_contacto_principal'] === 1) {
            $stmt = $conexion->prepare(
                'SELECT id_tutor FROM estudiante_tutor
                 WHERE id_estudiante = ? ORDER BY id_tutor ASC LIMIT 1 FOR UPDATE'
            );
            $stmt->bind_param('i', $idEstudiante);
            $stmt->execute();
            $tutorPromovido = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($tutorPromovido !== null) {
                $idTutorPromovido = (int) $tutorPromovido['id_tutor'];
                ejecutarMutacionAuditada(
                    $conexion,
                    'estudiante_tutor',
                    'UPDATE',
                    ['id_estudiante' => $idEstudiante, 'id_tutor' => $idTutorPromovido],
                    function () use ($conexion, $idEstudiante, $idTutorPromovido): bool {
                        $stmt = $conexion->prepare(
                            'UPDATE estudiante_tutor SET es_contacto_principal = TRUE
                             WHERE id_estudiante = ? AND id_tutor = ?'
                        );
                        $stmt->bind_param('ii', $idEstudiante, $idTutorPromovido);
                        $stmt->execute();
                        $stmt->close();
                        return true;
                    },
                    true
                );
            }
        }

        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }

    respuestaJson(true, 'Tutor desvinculado correctamente.');
} catch (mysqli_sql_exception $e) {
    error_log('Error al desvincular tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al desvincular el tutor.', null, 500);
} catch (Throwable $e) {
    error_log('Error al desvincular tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al desvincular el tutor.', null, 500);
} finally {
    $conexion->close();
}
