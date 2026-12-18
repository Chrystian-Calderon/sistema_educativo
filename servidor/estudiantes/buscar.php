<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA'], true);

$q = trim($_GET['q'] ?? '');
$limite = 20;

$conexion = conectar();

try {
    if ($q === '') {
        $stmt = $conexion->prepare(
            "SELECT id_estudiante, ci, codigo_rude, nombres, apellido_paterno, apellido_materno, estado
             FROM estudiantes
             WHERE estado = 'ACTIVO'
             ORDER BY apellido_paterno ASC, apellido_materno ASC
             LIMIT ?"
        );
        $stmt->bind_param('i', $limite);
    } else {
        $like = "%{$q}%";
        $stmt = $conexion->prepare(
            "SELECT id_estudiante, ci, codigo_rude, nombres, apellido_paterno, apellido_materno, estado
             FROM estudiantes
             WHERE estado = 'ACTIVO'
               AND (apellido_paterno LIKE ? OR apellido_materno LIKE ? OR nombres LIKE ? OR ci LIKE ? OR codigo_rude LIKE ?)
             ORDER BY apellido_paterno ASC, apellido_materno ASC
             LIMIT ?"
        );
        $stmt->bind_param('sssssi', $like, $like, $like, $like, $like, $limite);
    }
    $stmt->execute();
    $estudiantes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $resultado = array_map(static function (array $e): array {
        return [
            'id_estudiante' => (int) $e['id_estudiante'],
            'ci'            => $e['ci'],
            'codigo_rude'   => $e['codigo_rude'],
            'nombre'        => trim($e['apellido_paterno'] . ' ' . ($e['apellido_materno'] ?? '') . ', ' . $e['nombres']),
            'estado'        => $e['estado'],
        ];
    }, $estudiantes);

    respuestaJson(true, 'Estudiantes encontrados.', $resultado);
} catch (Throwable $e) {
    error_log('Error al buscar estudiantes: ' . $e->getMessage());
    respuestaJson(false, 'Error al buscar estudiantes.', null, 500);
} finally {
    $conexion->close();
}
