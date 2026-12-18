<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$grado = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM grados WHERE id_grado = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $grado = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$niveles = $conexion->query('SELECT id_nivel, nombre FROM niveles ORDER BY nombre ASC')->fetch_all(MYSQLI_ASSOC);

$conexion->close();

pagina('cliente/pages/admin/grados/form.php', [
    'grado'   => $grado,
    'niveles' => $niveles,
]);
