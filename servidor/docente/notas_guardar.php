<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');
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
            $stmtDetalle = $conexion->prepare(
                'SELECT id_detalle_nota FROM detalle_notas
                 WHERE id_matricula = ? AND id_criterio = ? LIMIT 1 FOR UPDATE'
            );
            $stmtDetalle->bind_param('ii', $idM, $idCriterio);
            $stmtDetalle->execute();
            $detalleExistente = $stmtDetalle->get_result()->fetch_assoc();
            $stmtDetalle->close();

            if ($detalleExistente === null) {
                ejecutarMutacionAuditada($conexion, 'detalle_notas', 'INSERT', null, function () use (
                    $conexion, $idM, $idCriterio, $valor
                ): int {
                    $stmt = $conexion->prepare(
                        'INSERT INTO detalle_notas (id_matricula, id_criterio, nota_obtenida)
                         VALUES (?, ?, ?)'
                    );
                    $stmt->bind_param('iid', $idM, $idCriterio, $valor);
                    $stmt->execute();
                    $id = $conexion->insert_id;
                    $stmt->close();
                    return $id;
                }, true);
            } else {
                $idDetalle = (int) $detalleExistente['id_detalle_nota'];
                ejecutarMutacionAuditada($conexion, 'detalle_notas', 'UPDATE', $idDetalle, function () use (
                    $conexion, $idDetalle, $valor
                ): bool {
                    $stmt = $conexion->prepare(
                        'UPDATE detalle_notas SET nota_obtenida = ? WHERE id_detalle_nota = ?'
                    );
                    $stmt->bind_param('di', $valor, $idDetalle);
                    $stmt->execute();
                    $stmt->close();
                    return true;
                }, true);
            }
        }

        $notaFinal = calcularNotaFinal(
            $conexion,
            $item['matricula'],
            $idAsignacion,
            $idTrimestre,
            $item['directa']
        );

        $idM = $item['matricula'];
        $stmtNota = $conexion->prepare(
            'SELECT id_nota_trimestral, estado FROM notas_trimestrales
             WHERE id_matricula = ? AND id_asignacion = ? AND id_trimestre = ?
             LIMIT 1 FOR UPDATE'
        );
        $stmtNota->bind_param('iii', $idM, $idAsignacion, $idTrimestre);
        $stmtNota->execute();
        $notaExistente = $stmtNota->get_result()->fetch_assoc();
        $stmtNota->close();
        if ($notaExistente !== null && $notaExistente['estado'] === 'PUBLICADA') {
            $conexion->rollback();
            respuestaJson(false, 'La nota ya fue publicada y no se puede modificar.', null, 409);
        }

        if ($notaExistente === null) {
            ejecutarMutacionAuditada($conexion, 'notas_trimestrales', 'INSERT', null, function () use (
                $conexion, $idM, $idAsignacion, $idTrimestre, $notaFinal
            ): int {
                $stmt = $conexion->prepare(
                    "INSERT INTO notas_trimestrales
                        (id_matricula, id_asignacion, id_trimestre, nota_final_trimestre, estado)
                     VALUES (?, ?, ?, ?, 'BORRADOR')"
                );
                $stmt->bind_param('iiid', $idM, $idAsignacion, $idTrimestre, $notaFinal);
                $stmt->execute();
                $id = $conexion->insert_id;
                $stmt->close();
                return $id;
            }, true);
        } else {
            $idNota = (int) $notaExistente['id_nota_trimestral'];
            ejecutarMutacionAuditada($conexion, 'notas_trimestrales', 'UPDATE', $idNota, function () use (
                $conexion, $idM, $idAsignacion, $idTrimestre, $notaFinal, $idNota
            ): bool {
                $stmt = $conexion->prepare(
                    "UPDATE notas_trimestrales
                     SET nota_final_trimestre = ?, estado = 'BORRADOR'
                     WHERE id_nota_trimestral = ?"
                );
                $stmt->bind_param('di', $notaFinal, $idNota);
                $stmt->execute();
                $stmt->close();
                return true;
            }, true);
        }
    }

    $conexion->commit();

    respuestaJson(true, 'Notas guardadas como BORRADOR.', ['guardadas' => count($lote)]);
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al guardar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al guardar las notas.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    error_log('Error al guardar notas: ' . $e->getMessage());
    respuestaJson(false, 'Error al guardar las notas.', null, 500);
} finally {
    $conexion->close();
}
