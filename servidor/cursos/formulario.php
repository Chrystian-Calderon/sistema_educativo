<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$curso = null;

if ($id > 0) {
    $stmt = $conexion->prepare('SELECT * FROM cursos_paralelos WHERE id_curso_paralelo = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $curso = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$gestiones = $conexion->query('SELECT id_gestion, anio, estado FROM gestiones ORDER BY anio DESC')->fetch_all(MYSQLI_ASSOC);
$grados = $conexion->query(
    'SELECT g.id_grado, g.nombre, n.nombre AS nombre_nivel
     FROM grados g JOIN niveles n ON n.id_nivel = g.id_nivel
     ORDER BY n.nombre ASC, g.orden ASC'
)->fetch_all(MYSQLI_ASSOC);

$gestionPre = (int) ($_GET['gestion'] ?? 0);

$conexion->close();

pagina('cliente/pages/admin/cursos/form.php', [
    'curso'        => $curso,
    'gestiones'    => $gestiones,
    'grados'       => $grados,
    'gestionPre'   => $gestionPre,
]);
