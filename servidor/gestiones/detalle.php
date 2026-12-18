<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $conexion->close();
    respuestaJson(false, 'Identificador de gestión no válido.', null, 422);
}

$stmt = $conexion->prepare('SELECT * FROM gestiones WHERE id_gestion = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$gestion = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($gestion === null) {
    $conexion->close();
    respuestaJson(false, 'Gestión no encontrada.', null, 404);
}

$stmt = $conexion->prepare('SELECT * FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED) ASC');
$stmt->bind_param('i', $id);
$stmt->execute();
$trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conexion->prepare(
    "SELECT c.id_curso_paralelo, c.paralelo, c.turno, c.cupo_maximo,
            g.nombre AS nombre_grado, n.nombre AS nombre_nivel,
            (SELECT COUNT(*) FROM matriculas m WHERE m.id_curso_paralelo = c.id_curso_paralelo) AS matriculados
     FROM cursos_paralelos c
     JOIN grados g ON g.id_grado = c.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     WHERE c.id_gestion = ?
     ORDER BY n.nombre ASC, g.orden ASC, c.paralelo ASC, c.turno ASC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$cursos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conexion->close();

pagina('cliente/pages/admin/gestiones/detalle.php', [
    'gestion'    => $gestion,
    'trimestres' => $trimestres,
    'cursos'     => $cursos,
]);
