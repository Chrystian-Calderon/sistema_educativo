<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tutor = null;
$estudiantesVinculados = [];

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM tutores WHERE id_tutor = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $tutor = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($tutor !== null) {
        $stmt = $conexion->prepare(
            "SELECT e.id_estudiante, e.ci, e.nombres, e.apellido_paterno, e.apellido_materno, e.estado,
                    et.parentesco, et.es_contacto_principal
             FROM estudiante_tutor et
             JOIN estudiantes e ON e.id_estudiante = et.id_estudiante
             WHERE et.id_tutor = ?
             ORDER BY e.apellido_paterno ASC"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $estudiantesVinculados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$conexion->close();

pagina('cliente/pages/admin/tutores/form.php', [
    'tutor'                => $tutor,
    'estudiantesVinculados'=> $estudiantesVinculados,
]);
