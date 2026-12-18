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
    $filas = $datos['filas'] ?? [];

    if (!is_array($filas) || empty($filas)) {
        respuestaJson(false, 'No hay notas para guardar.', null, 422);
    }

    $asignacion = docenteAsignacion($conexion, $idAsignacion, $idDocente);
    if ($asignacion === null) {
        respuestaJson(false, 'La asignación no existe o no le pertenece.', null, 404);
    }

    $trimestre = docenteTrimestre($conexion, $idTrimestre, (int) $asignacion['id_gestion']);
    if ($trimestre === null) {
        respuestaJson(false, 'El trimestre no pertenece a la gestión del curso.', null, 422);
    }

    // RNF-05: trimestre cerrado → nada mutable
    if (trimestreCerrado($trimestre)) {
        respuestaJson(false, 'El trimestre está CERRADO: las notas son inmutables (RNF-05).', null, 409);
    }

    // Criterios permitidos de esta asignación+trimestre (clave => puntaje máximo)
    $stmt = $conexion->prepare(
        'SELECT id_criterio, puntaje_maximo FROM criterios_evaluacion
         WHERE id_asignacion = ? AND id_trimestre = ?'
    );
    $stmt->bind_param('ii', $idAsignacion, $idTrimestre);
    $stmt->execute();
    $criterios = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $c) {
        $criterios[(int) $c['id_criterio']] = (float) $c['puntaje_maximo'];
    }
    $stmt->close();

    $idCurso = (int) $asignacion['id_curso_paralelo'];

    // Matrículas válidas de este curso
    $stmt = $conexion->prepare('SELECT id_matricula FROM matriculas WHERE id_curso_paralelo = ?');
    $stmt->bind_param('i', $idCurso);
    $stmt->execute();
    $matriculasValidas = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $m) {
        $matriculasValidas[(int) $m['id_matricula']] = true;
    }
    $stmt->close();

    // Notas ya PUBLICADAS en este lote → bloqueo total (RNF-05)
    $idsMatriculas = [];
    foreach ($filas as $fila) {
        $idsMatriculas[] = (int) ($fila['id_matricula'] ?? 0);
    }
    $idsMatriculas = array_values(array_unique(array_filter($idsMatriculas)));
    if (empty($idsMatriculas)) {
        respuestaJson(false, 'No hay filas válidas para guardar.', null, 422);
    }

    $ph = implode(',', array_fill(0, count($idsMatriculas), '?'));
    $stmt = $conexion->prepare(
        "SELECT id_matricula FROM notas_trimestrales
         WHERE id_asignacion = ? AND id_trimestre = ? AND estado = 'PUBLICADA'
           AND id_matricula IN ({$ph})"
    );
    $tipos = 'ii' . str_repeat('i', count($idsMatriculas));
    $stmt->bind_param($tipos, ...array_merge([$idAsignacion, $idTrimestre], $idsMatriculas));
    $stmt->execute();
    $publicadas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (!empty($publicadas)) {
        respuestaJson(false, 'Hay notas ya PUBLICADAS en la selección: no pueden modificarse (RNF-05).', null, 409);
    }

    // Validación de valores + normalización
    $lote = [];
    foreach ($filas as $fila) {
        $idMatricula = (int) ($fila['id_matricula'] ?? 0);
        if (!isset($matriculasValidas[$idMatricula])) {
            respuestaJson(false, 'Una matrícula no pertenece a este curso.', null, 422);
        }

        $notasFila = $fila['notas'] ?? [];
        $notaDirecta = $fila['nota_directa'] ?? null;

        if (empty($criterios)) {
            // Sin criterios → nota directa obligatoria 0–100
            if ($notaDirecta === null || $notaDirecta === '') {
                respuestaJson(false, 'Ingrese la nota directa del trimestre (0 a 100).', null, 422);
            }
            $notaDirecta = (float) $notaDirecta;
            if ($notaDirecta < 0 || $notaDirecta > 100) {
                respuestaJson(false, 'La nota directa debe estar entre 0 y 100.', null, 422);
            }
            $lote[] = ['matricula' => $idMatricula, 'detalles' => [], 'directa' => $notaDirecta];
            continue;
        }

        $detalles = [];
        if (is_array($notasFila)) {
            foreach ($notasFila as $keyCriterio => $valor) {
                $idCriterio = (int) $keyCriterio;
                if (!array_key_exists($idCriterio, $criterios)) {
                    respuestaJson(false, 'Un criterio no pertenece a esta materia y trimestre.', null, 422);
                }
                if ($valor === '' || $valor === null) {
                    continue; // sin calificar aún
                }
                $valor = (float) $valor;
                $max = $criterios[$idCriterio];
                if ($valor < 0 || $valor > $max) {
                    respuestaJson(
                        false,
                        'La nota de un criterio supera su puntaje máximo (' . number_format($max, 2) . ').',
                        null,
                        422
                    );
                }
                $detalles[$idCriterio] = $valor;
            }
        }
        $lote[] = ['matricula' => $idMatricula, 'detalles' => $detalles, 'directa' => null];
    }

    // Escritura transaccional
    $conexion->begin_transaction();

    foreach ($lote as $item) {
        foreach ($item['detalles'] as $idCriterio => $valor) {
            $idM = $item['matricula'];
            $stmtDetalle = $conexion->prepare('CALL sp_guardar_detalle_nota(?, ?, ?, ?, ?, ?)');
            $stmtDetalle->bind_param(
                'iiiiid',
                $idDocente,
                $idM,
                $idAsignacion,
                $idTrimestre,
                $idCriterio,
                $valor
            );
            $stmtDetalle->execute();
            $stmtDetalle->close();
        }

        $notaFinal = calcularNotaFinal(
            $conexion,
            $item['matricula'],
            $idAsignacion,
            $idTrimestre,
            $item['directa']
        );

        $idM = $item['matricula'];
        $stmtNota = $conexion->prepare('CALL sp_guardar_nota_borrador(?, ?, ?, ?, ?)');
        $stmtNota->bind_param('iiiid', $idDocente, $idM, $idAsignacion, $idTrimestre, $notaFinal);
        $stmtNota->execute();
        $stmtNota->close();
    }

    $conexion->commit();

    respuestaJson(true, 'Notas guardadas como BORRADOR.', ['guardadas' => count($lote)]);
} catch (mysqli_sql_exception $e) {
    $conexion->rollback();
    if (respuestaErrorProcedimiento($e)) {
        return;
    }
    error_log('Error al guardar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al guardar las notas.', null, 500);
} catch (Throwable $e) {
    $conexion->rollback();
    error_log('Error al guardar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al guardar las notas.', null, 500);
} finally {
    $conexion->close();
}
