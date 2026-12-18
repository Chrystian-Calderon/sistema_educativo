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
    $parentesco = trim($datos['parentesco'] ?? '');
    $esContactoPrincipal = !empty($datos['es_contacto_principal']);
    $viveConEstudiante = !empty($datos['vive_con_estudiante']);

    $parentescos = ['PADRE', 'MADRE', 'ABUELO_A', 'TIO_A', 'APODERADO_LEGAL', 'OTRO'];

    if ($idEstudiante <= 0 || $idTutor <= 0) {
        respuestaJson(false, 'Seleccione el estudiante y el tutor.', null, 422);
    }
    if (!in_array($parentesco, $parentescos, true)) {
        respuestaJson(false, 'Seleccione un parentesco válido.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT id_estudiante FROM estudiantes WHERE id_estudiante = ?');
    $stmt->bind_param('i', $idEstudiante);
    $stmt->execute();
    $estOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    $stmt = $conexion->prepare('SELECT id_tutor FROM tutores WHERE id_tutor = ?');
    $stmt->bind_param('i', $idTutor);
    $stmt->execute();
    $tutOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$estOk || !$tutOk) {
        respuestaJson(false, 'El estudiante o el tutor no existe.', null, 422);
    }

    $stmt = $conexion->prepare(
        'SELECT COUNT(*) AS n FROM estudiante_tutor WHERE id_estudiante = ? AND id_tutor = ?'
    );
    $stmt->bind_param('ii', $idEstudiante, $idTutor);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ese tutor ya está vinculado al estudiante.', null, 422);
    }

    $conexion->begin_transaction();
    try {
        // Máximo un contacto principal por estudiante (regla de aplicación)
        if ($esContactoPrincipal) {
            $stmt = $conexion->prepare(
                'SELECT id_tutor FROM estudiante_tutor
                 WHERE id_estudiante = ? AND es_contacto_principal = TRUE
                 FOR UPDATE'
            );
            $stmt->bind_param('i', $idEstudiante);
            $stmt->execute();
            $vinculosPrincipales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            foreach ($vinculosPrincipales as $vinculoPrincipal) {
                $idTutorAnterior = (int) $vinculoPrincipal['id_tutor'];
                ejecutarMutacionAuditada(
                    $conexion,
                    'estudiante_tutor',
                    'UPDATE',
                    ['id_estudiante' => $idEstudiante, 'id_tutor' => $idTutorAnterior],
                    function () use ($conexion, $idEstudiante, $idTutorAnterior): bool {
                        $stmt = $conexion->prepare(
                            'UPDATE estudiante_tutor SET es_contacto_principal = FALSE
                             WHERE id_estudiante = ? AND id_tutor = ?'
                        );
                        $stmt->bind_param('ii', $idEstudiante, $idTutorAnterior);
                        $stmt->execute();
                        $stmt->close();
                        return true;
                    },
                    true
                );
            }
        } else {
            // Si era el único contacto principal, no dejar sin principal: solo aplicar si hay otros
            $stmt = $conexion->prepare(
                'SELECT COUNT(*) AS n FROM estudiante_tutor WHERE id_estudiante = ? AND es_contacto_principal = TRUE'
            );
            $stmt->bind_param('i', $idEstudiante);
            $stmt->execute();
            $principales = (int) $stmt->get_result()->fetch_assoc()['n'];
            $stmt->close();
            if ($principales === 0) {
                $esContactoPrincipal = true; // forzar al menos uno
            }
        }

        $principal = $esContactoPrincipal ? 1 : 0;
        $vive = $viveConEstudiante ? 1 : 0;
        ejecutarMutacionAuditada(
            $conexion,
            'estudiante_tutor',
            'INSERT',
            ['id_estudiante' => $idEstudiante, 'id_tutor' => $idTutor],
            function () use ($conexion, $idEstudiante, $idTutor, $parentesco, $principal, $vive): bool {
                $stmt = $conexion->prepare(
                    'INSERT INTO estudiante_tutor
                        (id_estudiante, id_tutor, parentesco, es_contacto_principal, vive_con_estudiante)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('iisii', $idEstudiante, $idTutor, $parentesco, $principal, $vive);
                $stmt->execute();
                $stmt->close();
                return true;
            },
            true
        );

        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }

    respuestaJson(true, 'Tutor vinculado correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ese tutor ya está vinculado al estudiante.', null, 422);
    }
    error_log('Error al vincular tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al vincular el tutor.', null, 500);
} catch (Throwable $e) {
    error_log('Error al vincular tutor: ' . $e->getMessage());
    respuestaJson(false, 'Error al vincular el tutor.', null, 500);
} finally {
    $conexion->close();
}
