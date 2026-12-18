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
    $idMatricula = (int) ($datos['id_matricula'] ?? 0); // 0 = publicar todas las BORRADOR

    $asignacion = docenteAsignacion($conexion, $idAsignacion, $idDocente);
    if ($asignacion === null) {
        respuestaJson(false, 'La asignación no existe o no le pertenece.', null, 404);
    }

    $trimestre = docenteTrimestre($conexion, $idTrimestre, (int) $asignacion['id_gestion']);
    if ($trimestre === null) {
        respuestaJson(false, 'El trimestre no pertenece a la gestión del curso.', null, 422);
    }

    // RNF-05: no se publica en un trimestre cerrado
    if (trimestreCerrado($trimestre)) {
        respuestaJson(false, 'El trimestre está CERRADO: no se pueden publicar notas (RNF-05).', null, 409);
    }

    // Notas objetivo (BORRADOR)
    $sql = 'SELECT id_nota_trimestral, id_matricula, nota_final_trimestre, estado
            FROM notas_trimestrales
            WHERE id_asignacion = ? AND id_trimestre = ? AND estado = \'BORRADOR\'';
    if ($idMatricula > 0) {
        $sql .= ' AND id_matricula = ?';
    }
    $stmt = $conexion->prepare($sql);
    if ($idMatricula > 0) {
        $stmt->bind_param('iii', $idAsignacion, $idTrimestre, $idMatricula);
    } else {
        $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
    }
    $stmt->execute();
    $objetivos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($idMatricula > 0 && empty($objetivos)) {
        // ¿Existe ya publicada? → idempotente
        $stmt = $conexion->prepare(
            "SELECT COUNT(*) AS n FROM notas_trimestrales
             WHERE id_asignacion = ? AND id_trimestre = ? AND id_matricula = ? AND estado = 'PUBLICADA'"
        );
        $stmt->bind_param('iii', $idAsignacion, $idTrimestre, $idMatricula);
        $stmt->execute();
        $n = (int) $stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        if ($n > 0) {
            respuestaJson(true, 'La nota ya estaba publicada.');
        }
        respuestaJson(false, 'No existe nota en BORRADOR para ese estudiante.', null, 404);
    }

    if (empty($objetivos)) {
        respuestaJson(false, 'No hay notas en BORRADOR para publicar.', null, 404);
    }

    // Publicar de forma transaccional y recalcular la nota en MariaDB.
    $conexion->begin_transaction();
    $publicadas = 0;
    foreach ($objetivos as $nota) {
        $idNota = (int) $nota['id_nota_trimestral'];
        $stmtPublicar = $conexion->prepare('CALL sp_publicar_nota(?, ?)');
        $stmtPublicar->bind_param('ii', $idDocente, $idNota);
        $stmtPublicar->execute();
        $resultado = $stmtPublicar->get_result();
        $publicadas += (int) $resultado->fetch_assoc()['changed'];
        $resultado->free();
        $stmtPublicar->close();
    }
    $conexion->commit();

    respuestaJson(true, $publicadas . ' nota(s) publicada(s). Los estudiantes ya ven sus calificaciones finales.', [
        'publicadas' => $publicadas,
    ]);
} catch (mysqli_sql_exception $e) {
    $conexion->rollback();
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    error_log('Error al publicar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al publicar las notas.', null, 500);
} catch (Throwable $e) {
    $conexion->rollback();
    error_log('Error al publicar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al publicar las notas.', null, 500);
} finally {
    $conexion->close();
}
