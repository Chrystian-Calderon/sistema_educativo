<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$conexion = conectar();
$bloqueoGestionActiva = false;

try {
    $datos = json_decode(file_get_contents('php://input'), true);

    $anio = (int) ($datos['anio'] ?? 0);
    $fechaInicio = trim($datos['fecha_inicio'] ?? '');
    $fechaFin = trim($datos['fecha_fin'] ?? '');
    $estado = trim($datos['estado'] ?? 'PLANIFICACION');

    if ($anio < 1990 || $anio > 2100) {
        respuestaJson(false, 'Ingrese un año válido (1990–2100).', null, 422);
    }
    if ($fechaInicio === '' || $fechaFin === '' || !validarFecha($fechaInicio) || !validarFecha($fechaFin)) {
        respuestaJson(false, 'Ingrese fechas de inicio y fin válidas.', null, 422);
    }
    if ($fechaFin <= $fechaInicio) {
        respuestaJson(false, 'La fecha de fin debe ser posterior a la fecha de inicio.', null, 422);
    }
    if (!in_array($estado, ['PLANIFICACION', 'ACTIVA', 'CERRADA'], true)) {
        $estado = 'PLANIFICACION';
    }

    $stmt = $conexion->prepare("SELECT GET_LOCK('colegio_gestion_activa', 10) AS adquirido");
    $stmt->execute();
    $bloqueo = (int) $stmt->get_result()->fetch_assoc()['adquirido'];
    $stmt->close();
    if ($bloqueo !== 1) {
        respuestaJson(false, 'No se pudo completar la operación concurrente. Inténtelo nuevamente.', null, 409);
    }
    $bloqueoGestionActiva = true;

    $conexion->begin_transaction();
    $stmt = $conexion->prepare("SELECT id_gestion FROM gestiones WHERE estado = 'ACTIVA' LIMIT 1 FOR UPDATE");
    $stmt->execute();
    $gestionActiva = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($estado === 'ACTIVA' && $gestionActiva !== null) {
        $conexion->rollback();
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
        $bloqueoGestionActiva = false;
        respuestaJson(false, 'Ya existe otra gestión ACTIVA.', null, 422);
    }

    $idGestion = ejecutarMutacionAuditada($conexion, 'gestiones', 'INSERT', null, function () use (
        $conexion, $anio, $fechaInicio, $fechaFin, $estado
    ): int {
        $stmt = $conexion->prepare(
            'INSERT INTO gestiones (anio, fecha_inicio, fecha_fin, estado)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('isss', $anio, $fechaInicio, $fechaFin, $estado);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    }, true);

    $inicioGestion = new DateTime($fechaInicio);
    $finGestion = new DateTime($fechaFin);
    $dias = (int) $inicioGestion->diff($finGestion)->days + 1;
    $diasBase = intdiv($dias, 3);
    $diasTercerTrimestre = $dias - (2 * $diasBase);
    $offset = 0;
    $nombres = ['Primer Trimestre', 'Segundo Trimestre', 'Tercer Trimestre'];

    for ($i = 0; $i < 3; $i++) {
        $largo = $i < 2 ? $diasBase : $diasTercerTrimestre;
        $inicioTrimestre = (clone $inicioGestion)->modify("+{$offset} days");
        $finTrimestre = (clone $inicioGestion)->modify('+' . ($offset + $largo - 1) . ' days');
        $numero = (string) ($i + 1);
        $nombre = $nombres[$i];
        $inicioSql = $inicioTrimestre->format('Y-m-d');
        $finSql = $finTrimestre->format('Y-m-d');

        ejecutarMutacionAuditada($conexion, 'trimestres', 'INSERT', null, function () use (
            $conexion, $idGestion, $numero, $nombre, $inicioSql, $finSql
        ): int {
            $stmt = $conexion->prepare(
                "INSERT INTO trimestres
                    (id_gestion, numero, nombre, fecha_inicio, fecha_fin, estado)
                 VALUES (?, ?, ?, ?, ?, 'ABIERTO')"
            );
            $stmt->bind_param('issss', $idGestion, $numero, $nombre, $inicioSql, $finSql);
            $stmt->execute();
            $id = $conexion->insert_id;
            $stmt->close();
            return $id;
        }, true);
        $offset += $largo;
    }

    $conexion->commit();
    $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    $bloqueoGestionActiva = false;

    respuestaJson(true, 'Gestión creada correctamente con sus tres trimestres.', [
        'id_gestion' => (int) $idGestion,
    ]);
} catch (mysqli_sql_exception $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ($bloqueoGestionActiva) {
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    }
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe una gestión para ese año.', null, 422);
    }
    error_log('Error al crear gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al crear la gestión.', null, 500);
} catch (Throwable $e) {
    if ($conexion->server_status & MYSQLI_SERVER_STATUS_IN_TRANS) {
        $conexion->rollback();
    }
    if ($bloqueoGestionActiva) {
        $conexion->query("SELECT RELEASE_LOCK('colegio_gestion_activa')");
    }
    error_log('Error al crear gestión: ' . $e->getMessage());
    respuestaJson(false, 'Error al crear la gestión.', null, 500);
} finally {
    $conexion->close();
}

function validarFecha(string $fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}
