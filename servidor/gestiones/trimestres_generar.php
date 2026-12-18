<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();

try {
    $datos = json_decode(file_get_contents('php://input'), true);
    $idGestion = (int) ($datos['id_gestion'] ?? 0);

    if ($idGestion <= 0) {
        respuestaJson(false, 'Identificador de gestión no válido.', null, 422);
    }

    $stmt = $conexion->prepare('SELECT * FROM gestiones WHERE id_gestion = ? LIMIT 1');
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $gestion = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($gestion === null) {
        respuestaJson(false, 'Gestión no encontrada.', null, 404);
    }

    $stmt = $conexion->prepare('SELECT COUNT(*) AS n FROM trimestres WHERE id_gestion = ?');
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $existentes = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    if ($existentes >= 3) {
        respuestaJson(false, 'La gestión ya tiene sus tres trimestres.', null, 422);
    }

    $ini = new DateTime($gestion['fecha_inicio']);
    $fin = new DateTime($gestion['fecha_fin']);
    $diasTotales = (int) $ini->diff($fin)->days;
    $tercio = max(1, (int) floor($diasTotales / 3));
    $nombres = ['Primer Trimestre', 'Segundo Trimestre', 'Tercer Trimestre'];

    $conexion->begin_transaction();
    try {
        $stmt = $conexion->prepare(
            "INSERT INTO trimestres (id_gestion, numero, nombre, fecha_inicio, fecha_fin, estado)
             VALUES (?, ?, ?, ?, ?, 'ABIERTO')"
        );

        for ($i = $existentes; $i < 3; $i++) {
            $tInicio = (clone $ini)->modify('+' . ($i * $tercio) . ' days');
            if ($i > 0) {
                $tInicio = (clone $tInicio)->modify('+1 day');
            }
            if ($i === 2) {
                $tFin = (clone $fin);
            } else {
                $tFin = (clone $ini)->modify('+' . (($i + 1) * $tercio) . ' days')->modify('-1 day');
            }

            $numero = (string) ($i + 1);
            $iniStr = $tInicio->format('Y-m-d');
            $finStr = $tFin->format('Y-m-d');
            $nombre = $nombres[$i];

            ejecutarMutacionAuditada($conexion, 'trimestres', 'INSERT', null, function () use (
                $conexion, $idGestion, $numero, $nombre, $iniStr, $finStr, $stmt
            ): int {
                $stmt->bind_param('issss', $idGestion, $numero, $nombre, $iniStr, $finStr);
                $stmt->execute();
                return $conexion->insert_id;
            }, true);
        }
        $stmt->close();

        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }

    respuestaJson(true, 'Trimestres generados correctamente.');
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Los trimestres ya existen para esta gestión.', null, 422);
    }
    error_log('Error al generar trimestres: ' . $e->getMessage());
    respuestaJson(false, 'Error al generar los trimestres.', null, 500);
} catch (Throwable $e) {
    error_log('Error al generar trimestres: ' . $e->getMessage());
    respuestaJson(false, 'Error al generar los trimestres.', null, 500);
} finally {
    $conexion->close();
}
