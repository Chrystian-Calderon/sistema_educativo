<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$contar = static function (string $sql) use ($conexion): int {
    return (int) $conexion->query($sql)->fetch_assoc()['n'];
};

$datos = [
    'gestiones'       => $contar('SELECT COUNT(*) AS n FROM gestiones'),
    'gestion_activa'  => $contar("SELECT COUNT(*) AS n FROM gestiones WHERE estado = 'ACTIVA'"),
    'niveles'         => $contar('SELECT COUNT(*) AS n FROM niveles'),
    'grados'          => $contar('SELECT COUNT(*) AS n FROM grados'),
    'cursos'          => $contar('SELECT COUNT(*) AS n FROM cursos_paralelos'),
    'estudiantes'     => $contar("SELECT COUNT(*) AS n FROM estudiantes WHERE estado = 'ACTIVO'"),
    'tutores'         => $contar('SELECT COUNT(*) AS n FROM tutores'),
    'matriculas'      => $contar(
        "SELECT COUNT(*) AS n FROM matriculas m
         JOIN cursos_paralelos c ON c.id_curso_paralelo = m.id_curso_paralelo
         JOIN gestiones g ON g.id_gestion = c.id_gestion
         WHERE g.estado = 'ACTIVA'"
    ),
    'docentes'        => $contar("SELECT COUNT(*) AS n FROM docentes WHERE estado = 'ACTIVO'"),
    'materias'        => $contar('SELECT COUNT(*) AS n FROM materias'),
    'asignaciones'    => $contar('SELECT COUNT(*) AS n FROM asignacion_materias'),
    'notas'           => $contar('SELECT COUNT(*) AS n FROM notas_trimestrales'),
    'notas_publicadas'=> $contar("SELECT COUNT(*) AS n FROM notas_trimestrales WHERE estado = 'PUBLICADA'"),
];

$gestionActiva = null;
$stmt = $conexion->query(
    "SELECT id_gestion, anio, fecha_inicio, fecha_fin
     FROM gestiones WHERE estado = 'ACTIVA' ORDER BY anio DESC LIMIT 1"
);
$gestionActiva = $stmt->fetch_assoc();

$trimestres = [];
if ($gestionActiva !== null) {
    $stmt = $conexion->prepare(
        'SELECT numero, nombre, estado FROM trimestres WHERE id_gestion = ? ORDER BY CAST(numero AS UNSIGNED)'
    );
    $idGestion = (int) $gestionActiva['id_gestion'];
    $stmt->bind_param('i', $idGestion);
    $stmt->execute();
    $trimestres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conexion->close();

pagina('cliente/pages/admin/DashboardColegio.php', [
    'datos'         => $datos,
    'gestionActiva' => $gestionActiva,
    'trimestres'    => $trimestres,
]);
