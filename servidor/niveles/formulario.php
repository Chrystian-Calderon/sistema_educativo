<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$nivel = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM niveles WHERE id_nivel = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $nivel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conexion->close();

pagina('cliente/pages/admin/niveles/form.php', [
    'nivel' => $nivel,
]);
