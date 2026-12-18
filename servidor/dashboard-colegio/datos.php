<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

requiereRol(['ADMIN', 'SECRETARIA']);

$conexion = conectar();

$serie = static function (string $sql) use ($conexion): array {
    $filas = [];
    $res = $conexion->query($sql);
    if ($res) {
        while ($fila = $res->fetch_assoc()) {
            $filas[] = $fila;
        }
        $res->free();
    }
    return $filas;
};

$datos = [];

// Matrículas por curso (gestión activa)
$datos['matriculasPorCurso'] = $serie(
    "SELECT CONCAT(n.nombre, ' ', g.nombre, '-', cp.paralelo) AS etiqueta,
            COUNT(*) AS total
     FROM matriculas m
     JOIN cursos_paralelos cp ON cp.id_curso_paralelo = m.id_curso_paralelo
     JOIN grados g ON g.id_grado = cp.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     JOIN gestiones ge ON ge.id_gestion = cp.id_gestion AND ge.estado = 'ACTIVA'
     GROUP BY n.nombre, g.nombre, g.orden, cp.paralelo
     ORDER BY n.nombre, g.orden, cp.paralelo"
);

// Estudiantes matriculados por nivel (gestión activa)
$datos['estudiantesPorNivel'] = $serie(
    "SELECT n.nombre AS etiqueta, COUNT(*) AS total
     FROM matriculas m
     JOIN cursos_paralelos cp ON cp.id_curso_paralelo = m.id_curso_paralelo
     JOIN grados g ON g.id_grado = cp.id_grado
     JOIN niveles n ON n.id_nivel = g.id_nivel
     JOIN gestiones ge ON ge.id_gestion = cp.id_gestion AND ge.estado = 'ACTIVA'
     GROUP BY n.nombre
     ORDER BY n.nombre"
);

// Promedio de notas publicadas por materia
$datos['promedioPorMateria'] = $serie(
    "SELECT ma.nombre AS etiqueta,
            ROUND(AVG(nt.nota_final_trimestre), 1) AS total,
            COUNT(*) AS registros
     FROM notas_trimestrales nt
     JOIN asignacion_materias am ON am.id_asignacion = nt.id_asignacion
     JOIN materias ma ON ma.id_materia = am.id_materia
     WHERE nt.estado = 'PUBLICADA'
     GROUP BY ma.id_materia, ma.nombre
     ORDER BY total DESC"
);

// Matrículas por gestión (últimas 6, ascendente para la línea de tiempo)
$porGestion = $serie(
    "SELECT g.anio AS etiqueta, COUNT(*) AS total
     FROM matriculas m
     JOIN cursos_paralelos cp ON cp.id_curso_paralelo = m.id_curso_paralelo
     JOIN gestiones g ON g.id_gestion = cp.id_gestion
     GROUP BY g.id_gestion, g.anio
     ORDER BY g.anio DESC
     LIMIT 6"
);
$datos['matriculasPorGestion'] = array_reverse($porGestion);

// Estado de notas (borrador vs publicada)
$datos['notasPorEstado'] = $serie(
    "SELECT estado AS etiqueta, COUNT(*) AS total
     FROM notas_trimestrales
     GROUP BY estado"
);

$conexion->close();

respuestaJson(true, 'KPIs del dashboard.', $datos);
