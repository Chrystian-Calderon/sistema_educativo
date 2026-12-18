<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN']);

$conexion = conectar();

$porPagina = 25;
$paginaActual = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($paginaActual < 1) $paginaActual = 1;

$buscar = trim($_GET['buscar'] ?? '');
$tabla = trim($_GET['tabla'] ?? '');
$accion = trim($_GET['accion'] ?? '');
$fechaDesde = trim($_GET['fecha_desde'] ?? '');
$fechaHasta = trim($_GET['fecha_hasta'] ?? '');

$tablasAuditadas = [
    'gestiones', 'trimestres', 'niveles', 'grados', 'cursos_paralelos',
    'estudiantes', 'tutores', 'estudiante_tutor', 'matriculas',
    'docentes', 'materias', 'asignacion_materias',
    'criterios_evaluacion', 'detalle_notas', 'notas_trimestrales', 'usuarios',
];

$where = [];
$parametros = [];
$tipos = '';

if ($buscar !== '') {
    $where[] = '(a.usuario LIKE ? OR a.id_registro LIKE ?)';
    $parametros[] = "%{$buscar}%";
    $parametros[] = "%{$buscar}%";
    $tipos .= 'ss';
}
if ($tabla !== '' && in_array($tabla, $tablasAuditadas, true)) {
    $where[] = 'a.tabla = ?';
    $parametros[] = $tabla;
    $tipos .= 's';
}
if ($accion !== '' && in_array($accion, ['INSERT', 'UPDATE', 'DELETE'], true)) {
    $where[] = 'a.accion = ?';
    $parametros[] = $accion;
    $tipos .= 's';
}
if ($fechaDesde !== '') {
    $where[] = 'a.fecha >= ?';
    $parametros[] = $fechaDesde . ' 00:00:00';
    $tipos .= 's';
}
if ($fechaHasta !== '') {
    $where[] = 'a.fecha <= ?';
    $parametros[] = $fechaHasta . ' 23:59:59';
    $tipos .= 's';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM auditoria_colegio a {$whereSql}");
if ($parametros) $stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginas = max(1, (int) ceil($total / $porPagina));
if ($paginaActual > $totalPaginas) $paginaActual = $totalPaginas;
$inicio = ($paginaActual - 1) * $porPagina;

$sql = "SELECT a.id_auditoria, a.tabla, a.accion, a.id_registro,
               a.datos_antes, a.datos_despues, a.usuario, a.fecha
        FROM auditoria_colegio a {$whereSql}
        ORDER BY a.id_auditoria DESC
        LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);
if ($parametros) {
    $stmt->bind_param($tipos . 'ii', ...array_merge($parametros, [$porPagina, $inicio]));
} else {
    $stmt->bind_param('ii', $porPagina, $inicio);
}
$stmt->execute();
$registros = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totales = ['INSERT' => 0, 'UPDATE' => 0, 'DELETE' => 0];
$res = $conexion->query(
    "SELECT accion, COUNT(*) AS total FROM auditoria_colegio GROUP BY accion"
);
if ($res) {
    while ($fila = $res->fetch_assoc()) {
        $totales[$fila['accion']] = (int) $fila['total'];
    }
    $res->free();
}

$conexion->close();

$consulta = [];
if ($buscar !== '') $consulta['buscar'] = $buscar;
if ($tabla !== '') $consulta['tabla'] = $tabla;
if ($accion !== '') $consulta['accion'] = $accion;
if ($fechaDesde !== '') $consulta['fecha_desde'] = $fechaDesde;
if ($fechaHasta !== '') $consulta['fecha_hasta'] = $fechaHasta;
$consulta['pagina'] = '';
$basePagina = url('/auditoria-colegio') . '?' . http_build_query($consulta);

pagina('cliente/pages/admin/auditoria_colegio/index.php', [
    'registros' => $registros,
    'paginaActual' => $paginaActual,
    'totalPaginas' => $totalPaginas,
    'total' => $total,
    'totales' => $totales,
    'tablasAuditadas' => $tablasAuditadas,
    'filtros' => [
        'buscar' => $buscar,
        'tabla' => $tabla,
        'accion' => $accion,
        'fecha_desde' => $fechaDesde,
        'fecha_hasta' => $fechaHasta,
    ],
    'basePagina' => $basePagina,
]);
