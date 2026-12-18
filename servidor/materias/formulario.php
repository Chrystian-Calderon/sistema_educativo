<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$materia = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM materias WHERE id_materia = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $materia = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conexion->close();

pagina('cliente/pages/admin/materias/form.php', [
    'materia' => $materia,
]);
