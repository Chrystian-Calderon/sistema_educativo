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
    $idGrado = (int) ($datos['id_grado'] ?? 0);
    $paralelo = trim($datos['paralelo'] ?? '');
    $turno = trim($datos['turno'] ?? 'MANANA');
    $cupo = (int) ($datos['cupo_maximo'] ?? 35);

    if ($idGestion <= 0 || $idGrado <= 0) {
        respuestaJson(false, 'Seleccione la gestión y el grado.', null, 422);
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

    // Validar existencia de gestión y grado
    $stmt = $conexion->prepare('SELECT id_gestion FROM gestiones WHERE id_gestion = ?');
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $gestionOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    $stmt = $conexion->prepare('SELECT id_grado FROM grados WHERE id_grado = ?');
    $stmt->bind_param('i', $idGrado);
    $stmt->execute();
    $gradoOk = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$gestionOk || !$gradoOk) {
        respuestaJson(false, 'La gestión o el grado seleccionado no existe.', null, 422);
    }

    $stmt = $conexion->prepare(
        'SELECT COUNT(*) AS n FROM cursos_paralelos
         WHERE id_gestion = ? AND id_grado = ? AND paralelo = ? AND turno = ?'
    );
    $stmt->bind_param('iiss', $idGestion, $idGrado, $paralelo, $turno);
    $stmt->execute();
    $existe = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($existe > 0) {
        respuestaJson(false, 'Ya existe ese paralelo/turno para el grado en la gestión seleccionada.', null, 422);
    }

    $id = ejecutarMutacionAuditada($conexion, 'cursos_paralelos', 'INSERT', null, function () use ($conexion, $idGestion, $idGrado, $paralelo, $turno, $cupo): int {
        $stmt = $conexion->prepare(
            'INSERT INTO cursos_paralelos (id_gestion, id_grado, paralelo, turno, cupo_maximo)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iissi', $idGestion, $idGrado, $paralelo, $turno, $cupo);
        $stmt->execute();
        $id = $conexion->insert_id;
        $stmt->close();
        return $id;
    });

    respuestaJson(true, 'Curso paralelo aperturado correctamente.', ['id_curso_paralelo' => $id]);
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        respuestaJson(false, 'Ya existe ese paralelo/turno para el grado en la gestión seleccionada.', null, 422);
    }
    error_log('Error al crear curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al aperturar el curso.', null, 500);
} catch (Throwable $e) {
    error_log('Error al crear curso: ' . $e->getMessage());
    respuestaJson(false, 'Error al aperturar el curso.', null, 500);
} finally {
    $conexion->close();
}
