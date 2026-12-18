USE colegio_db;

SET @auditor_usuario = 'seed_demo';
START TRANSACTION;

INSERT INTO gestiones (anio, fecha_inicio, fecha_fin, estado)
VALUES
    (2025, '2025-02-03', '2025-11-28', 'CERRADA'),
    (2026, '2026-02-02', '2026-11-27', 'ACTIVA')
ON DUPLICATE KEY UPDATE
    fecha_inicio = VALUES(fecha_inicio),
    fecha_fin = VALUES(fecha_fin),
    estado = VALUES(estado);

INSERT INTO niveles (nombre)
VALUES
    ('Inicial en Familia Comunitaria'),
    ('Primaria Comunitaria Vocacional'),
    ('Secundaria Comunitaria Productiva')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO grados (id_nivel, nombre, orden)
SELECT n.id_nivel, datos.nombre, datos.orden
FROM (
    SELECT 'Primaria Comunitaria Vocacional' AS nivel, '1ro de Primaria' AS nombre, 1 AS orden
    UNION ALL SELECT 'Primaria Comunitaria Vocacional', '2do de Primaria', 2
    UNION ALL SELECT 'Secundaria Comunitaria Productiva', '1ro de Secundaria', 1
) AS datos
JOIN niveles n ON n.nombre = datos.nivel
WHERE NOT EXISTS (
    SELECT 1
    FROM grados g
    WHERE g.id_nivel = n.id_nivel AND g.nombre = datos.nombre
);

INSERT INTO trimestres (id_gestion, numero, nombre, fecha_inicio, fecha_fin, estado)
SELECT g.id_gestion, datos.numero, datos.nombre, datos.fecha_inicio, datos.fecha_fin, datos.estado
FROM gestiones g
JOIN (
    SELECT 2025 AS anio, '1' AS numero, 'Primer Trimestre' AS nombre, '2025-02-03' AS fecha_inicio, '2025-05-09' AS fecha_fin, 'CERRADO' AS estado
    UNION ALL SELECT 2025, '2', 'Segundo Trimestre', '2025-05-10', '2025-08-15', 'CERRADO'
    UNION ALL SELECT 2025, '3', 'Tercer Trimestre', '2025-08-16', '2025-11-28', 'CERRADO'
    UNION ALL SELECT 2026, '1', 'Primer Trimestre', '2026-02-02', '2026-05-08', 'CERRADO'
    UNION ALL SELECT 2026, '2', 'Segundo Trimestre', '2026-05-09', '2026-08-14', 'CERRADO'
    UNION ALL SELECT 2026, '3', 'Tercer Trimestre', '2026-08-15', '2026-11-27', 'ABIERTO'
) AS datos ON datos.anio = g.anio
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    fecha_inicio = VALUES(fecha_inicio),
    fecha_fin = VALUES(fecha_fin),
    estado = VALUES(estado);

INSERT INTO cursos_paralelos (id_gestion, id_grado, paralelo, turno, cupo_maximo)
SELECT ge.id_gestion, gr.id_grado, datos.paralelo, datos.turno, datos.cupo
FROM (
    SELECT 2025 AS anio, '1ro de Primaria' AS grado, 'A' AS paralelo, 'MANANA' AS turno, 30 AS cupo
    UNION ALL SELECT 2025, '1ro de Secundaria', 'A', 'TARDE', 30
    UNION ALL SELECT 2026, '2do de Primaria', 'A', 'MANANA', 30
    UNION ALL SELECT 2026, '1ro de Primaria', 'B', 'MANANA', 30
    UNION ALL SELECT 2026, '1ro de Secundaria', 'A', 'TARDE', 30
) AS datos
JOIN gestiones ge ON ge.anio = datos.anio
JOIN grados gr ON gr.nombre = datos.grado
ON DUPLICATE KEY UPDATE cupo_maximo = VALUES(cupo_maximo);

INSERT INTO estudiantes
    (codigo_rude, ci, nombres, apellido_paterno, apellido_materno, fecha_nacimiento, genero, direccion, telefono_emergencia, estado)
VALUES
    ('DEMO-RUDE-2025-001', 'DEMO-EST-001', 'Valeria Fernanda', 'Quispe', 'Mamani', '2018-03-14', 'F', 'Zona Villa Adela, El Alto', '70000001', 'ACTIVO'),
    ('DEMO-RUDE-2025-002', 'DEMO-EST-002', 'Mateo Alejandro', 'Condori', 'Flores', '2018-07-22', 'M', 'Zona Central, La Paz', '70000002', 'ACTIVO'),
    ('DEMO-RUDE-2025-003', 'DEMO-EST-003', 'Camila Andrea', 'Choque', 'Rojas', '2018-11-05', 'F', 'Zona Senkata, El Alto', '70000003', 'ACTIVO'),
    ('DEMO-RUDE-2025-004', 'DEMO-EST-004', 'Diego Marcelo', 'Mamani', 'Vargas', '2012-04-19', 'M', 'Zona Cala Cala, Cochabamba', '70000004', 'ACTIVO'),
    ('DEMO-RUDE-2025-005', 'DEMO-EST-005', 'Lucia Isabel', 'Vargas', 'Apaza', '2012-09-30', 'F', 'Zona Sur, La Paz', '70000005', 'ACTIVO'),
    ('DEMO-RUDE-2026-006', 'DEMO-EST-006', 'Nicolas Gabriel', 'Flores', 'Quispe', '2019-01-11', 'M', 'Zona Norte, Oruro', '70000006', 'ACTIVO')
ON DUPLICATE KEY UPDATE
    nombres = VALUES(nombres),
    apellido_paterno = VALUES(apellido_paterno),
    apellido_materno = VALUES(apellido_materno),
    fecha_nacimiento = VALUES(fecha_nacimiento),
    genero = VALUES(genero),
    direccion = VALUES(direccion),
    telefono_emergencia = VALUES(telefono_emergencia),
    estado = VALUES(estado);

INSERT INTO tutores
    (ci, nombres, apellido_paterno, apellido_materno, telefono_principal, correo, ocupacion, direccion)
VALUES
    ('DEMO-TUT-001', 'Rosa Elena', 'Mamani', 'Quispe', '70000101', 'rosa.mamani@example.test', 'Comerciante', 'Zona Villa Adela, El Alto'),
    ('DEMO-TUT-002', 'Carlos Javier', 'Condori', 'Flores', '70000102', 'carlos.condori@example.test', 'Agricultor', 'Comunidad Achocalla, La Paz'),
    ('DEMO-TUT-003', 'Patricia Noemi', 'Vargas', 'Apaza', '70000103', 'patricia.vargas@example.test', 'Enfermera', 'Zona Cala Cala, Cochabamba')
ON DUPLICATE KEY UPDATE
    nombres = VALUES(nombres),
    apellido_paterno = VALUES(apellido_paterno),
    apellido_materno = VALUES(apellido_materno),
    telefono_principal = VALUES(telefono_principal),
    correo = VALUES(correo),
    ocupacion = VALUES(ocupacion),
    direccion = VALUES(direccion);

INSERT INTO estudiante_tutor (id_estudiante, id_tutor, parentesco, es_contacto_principal, vive_con_estudiante)
SELECT e.id_estudiante, t.id_tutor, datos.parentesco, TRUE, TRUE
FROM (
    SELECT 'DEMO-EST-001' AS ci_estudiante, 'DEMO-TUT-001' AS ci_tutor, 'MADRE' AS parentesco
    UNION ALL SELECT 'DEMO-EST-002', 'DEMO-TUT-002', 'PADRE'
    UNION ALL SELECT 'DEMO-EST-003', 'DEMO-TUT-001', 'MADRE'
    UNION ALL SELECT 'DEMO-EST-004', 'DEMO-TUT-003', 'MADRE'
    UNION ALL SELECT 'DEMO-EST-005', 'DEMO-TUT-003', 'MADRE'
    UNION ALL SELECT 'DEMO-EST-006', 'DEMO-TUT-002', 'PADRE'
) AS datos
JOIN estudiantes e ON e.ci = datos.ci_estudiante
JOIN tutores t ON t.ci = datos.ci_tutor
ON DUPLICATE KEY UPDATE
    parentesco = VALUES(parentesco),
    es_contacto_principal = VALUES(es_contacto_principal),
    vive_con_estudiante = VALUES(vive_con_estudiante);

INSERT INTO docentes
    (ci, nombres, apellido_paterno, apellido_materno, especialidad, telefono, correo, estado, fecha_contratacion)
VALUES
    ('DEMO-DOC-001', 'Mariana Soledad', 'Rojas', 'Mamani', 'Educacion primaria', '70000201', 'mariana.rojas@example.test', 'ACTIVO', '2020-02-03'),
    ('DEMO-DOC-002', 'Jorge Luis', 'Quispe', 'Condori', 'Matematicas', '70000202', 'jorge.quispe@example.test', 'ACTIVO', '2019-02-04')
ON DUPLICATE KEY UPDATE
    nombres = VALUES(nombres),
    apellido_paterno = VALUES(apellido_paterno),
    apellido_materno = VALUES(apellido_materno),
    especialidad = VALUES(especialidad),
    telefono = VALUES(telefono),
    correo = VALUES(correo),
    estado = VALUES(estado),
    fecha_contratacion = VALUES(fecha_contratacion);

INSERT INTO materias (codigo, nombre, area)
VALUES
    ('DEMO-COM', 'Comunicacion y Lenguajes', 'Comunidad y Sociedad'),
    ('DEMO-MAT', 'Matematica', 'Ciencia, Tecnologia y Produccion')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), area = VALUES(area);

INSERT INTO asignacion_materias (id_curso_paralelo, id_materia, id_docente, horas_semanales)
SELECT cp.id_curso_paralelo, m.id_materia, d.id_docente, datos.horas
FROM (
    SELECT 2025 AS anio, '1ro de Primaria' AS grado, 'A' AS paralelo, 'DEMO-COM' AS materia, 'DEMO-DOC-001' AS docente, 5 AS horas
    UNION ALL SELECT 2025, '1ro de Primaria', 'A', 'DEMO-MAT', 'DEMO-DOC-002', 5
    UNION ALL SELECT 2025, '1ro de Secundaria', 'A', 'DEMO-COM', 'DEMO-DOC-001', 4
    UNION ALL SELECT 2025, '1ro de Secundaria', 'A', 'DEMO-MAT', 'DEMO-DOC-002', 5
    UNION ALL SELECT 2026, '2do de Primaria', 'A', 'DEMO-COM', 'DEMO-DOC-001', 5
    UNION ALL SELECT 2026, '2do de Primaria', 'A', 'DEMO-MAT', 'DEMO-DOC-002', 5
    UNION ALL SELECT 2026, '1ro de Primaria', 'B', 'DEMO-COM', 'DEMO-DOC-001', 5
    UNION ALL SELECT 2026, '1ro de Primaria', 'B', 'DEMO-MAT', 'DEMO-DOC-002', 5
    UNION ALL SELECT 2026, '1ro de Secundaria', 'A', 'DEMO-COM', 'DEMO-DOC-001', 4
    UNION ALL SELECT 2026, '1ro de Secundaria', 'A', 'DEMO-MAT', 'DEMO-DOC-002', 5
) AS datos
JOIN gestiones ge ON ge.anio = datos.anio
JOIN grados gr ON gr.nombre = datos.grado
JOIN cursos_paralelos cp ON cp.id_gestion = ge.id_gestion AND cp.id_grado = gr.id_grado AND cp.paralelo = datos.paralelo
JOIN materias m ON m.codigo = datos.materia
JOIN docentes d ON d.ci = datos.docente
ON DUPLICATE KEY UPDATE id_docente = VALUES(id_docente), horas_semanales = VALUES(horas_semanales);

INSERT INTO matriculas
    (id_estudiante, id_curso_paralelo, tipo_ingreso, fecha_matricula, estado_matricula, observaciones)
SELECT e.id_estudiante, cp.id_curso_paralelo, datos.tipo_ingreso, datos.fecha_matricula, datos.estado, datos.observaciones
FROM (
    SELECT 'DEMO-EST-001' AS ci, 2025 AS anio, '1ro de Primaria' AS grado, 'A' AS paralelo, 'NUEVO' AS tipo_ingreso, '2025-01-20' AS fecha_matricula, 'APROBADO' AS estado, 'Registro demostrativo ficticio.' AS observaciones
    UNION ALL SELECT 'DEMO-EST-002', 2025, '1ro de Primaria', 'A', 'NUEVO', '2025-01-20', 'APROBADO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-003', 2025, '1ro de Primaria', 'A', 'NUEVO', '2025-01-21', 'APROBADO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-004', 2025, '1ro de Secundaria', 'A', 'NUEVO', '2025-01-22', 'APROBADO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-005', 2025, '1ro de Secundaria', 'A', 'NUEVO', '2025-01-22', 'APROBADO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-001', 2026, '2do de Primaria', 'A', 'ANTIGUO', '2026-01-19', 'INSCRITO', 'Promocion demostrativa; no altera la gestion anterior.'
    UNION ALL SELECT 'DEMO-EST-002', 2026, '2do de Primaria', 'A', 'ANTIGUO', '2026-01-19', 'INSCRITO', 'Promocion demostrativa; no altera la gestion anterior.'
    UNION ALL SELECT 'DEMO-EST-003', 2026, '2do de Primaria', 'A', 'ANTIGUO', '2026-01-20', 'INSCRITO', 'Promocion demostrativa; no altera la gestion anterior.'
    UNION ALL SELECT 'DEMO-EST-004', 2026, '1ro de Secundaria', 'A', 'ANTIGUO', '2026-01-21', 'INSCRITO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-005', 2026, '1ro de Secundaria', 'A', 'ANTIGUO', '2026-01-21', 'INSCRITO', 'Registro demostrativo ficticio.'
    UNION ALL SELECT 'DEMO-EST-006', 2026, '1ro de Primaria', 'B', 'NUEVO', '2026-01-22', 'INSCRITO', 'Registro demostrativo ficticio.'
) AS datos
JOIN estudiantes e ON e.ci = datos.ci
JOIN gestiones ge ON ge.anio = datos.anio
JOIN grados gr ON gr.nombre = datos.grado
JOIN cursos_paralelos cp ON cp.id_gestion = ge.id_gestion AND cp.id_grado = gr.id_grado AND cp.paralelo = datos.paralelo
ON DUPLICATE KEY UPDATE
    tipo_ingreso = VALUES(tipo_ingreso),
    fecha_matricula = VALUES(fecha_matricula),
    estado_matricula = VALUES(estado_matricula),
    observaciones = VALUES(observaciones);

INSERT INTO criterios_evaluacion
    (id_asignacion, id_trimestre, nombre_actividad, dimension, puntaje_maximo, ponderacion, fecha_evaluacion)
SELECT a.id_asignacion, tr.id_trimestre, datos.actividad, datos.dimension, datos.puntaje, datos.ponderacion, datos.fecha
FROM (
    SELECT 2025 AS anio, '1' AS trimestre, '1ro de Primaria' AS grado, 'A' AS paralelo, 'DEMO-COM' AS materia, 'Lectura comprensiva' AS actividad, 'SABER' AS dimension, 100.00 AS puntaje, 50.00 AS ponderacion, '2025-04-10' AS fecha
    UNION ALL SELECT 2025, '1', '1ro de Primaria', 'A', 'DEMO-COM', 'Expresion oral', 'HACER', 100.00, 50.00, '2025-04-24'
    UNION ALL SELECT 2026, '3', '2do de Primaria', 'A', 'DEMO-COM', 'Comprension lectora', 'SABER', 100.00, 60.00, '2026-10-15'
    UNION ALL SELECT 2026, '3', '2do de Primaria', 'A', 'DEMO-COM', 'Produccion de texto', 'HACER', 100.00, 40.00, '2026-11-05'
) AS datos
JOIN gestiones ge ON ge.anio = datos.anio
JOIN trimestres tr ON tr.id_gestion = ge.id_gestion AND tr.numero = datos.trimestre
JOIN grados gr ON gr.nombre = datos.grado
JOIN cursos_paralelos cp ON cp.id_gestion = ge.id_gestion AND cp.id_grado = gr.id_grado AND cp.paralelo = datos.paralelo
JOIN materias m ON m.codigo = datos.materia
JOIN asignacion_materias a ON a.id_curso_paralelo = cp.id_curso_paralelo AND a.id_materia = m.id_materia
WHERE NOT EXISTS (
    SELECT 1 FROM criterios_evaluacion ce
    WHERE ce.id_asignacion = a.id_asignacion AND ce.id_trimestre = tr.id_trimestre AND ce.nombre_actividad = datos.actividad
);

INSERT INTO detalle_notas (id_matricula, id_criterio, nota_obtenida, observacion)
SELECT ma.id_matricula, ce.id_criterio, datos.nota, 'Calificacion ficticia para demostracion.'
FROM (
    SELECT 'DEMO-EST-001' AS ci, 2025 AS anio, '1' AS trimestre, '1ro de Primaria' AS grado, 'DEMO-COM' AS materia, 'Lectura comprensiva' AS actividad, 82.00 AS nota
    UNION ALL SELECT 'DEMO-EST-002', 2025, '1', '1ro de Primaria', 'DEMO-COM', 'Lectura comprensiva', 91.00
    UNION ALL SELECT 'DEMO-EST-003', 2025, '1', '1ro de Primaria', 'DEMO-COM', 'Lectura comprensiva', 76.00
) AS datos
JOIN estudiantes e ON e.ci = datos.ci
JOIN gestiones ge ON ge.anio = datos.anio
JOIN trimestres tr ON tr.id_gestion = ge.id_gestion AND tr.numero = datos.trimestre
JOIN grados gr ON gr.nombre = datos.grado
JOIN cursos_paralelos cp ON cp.id_gestion = ge.id_gestion AND cp.id_grado = gr.id_grado AND cp.paralelo = 'A'
JOIN matriculas ma ON ma.id_estudiante = e.id_estudiante AND ma.id_curso_paralelo = cp.id_curso_paralelo
JOIN materias m ON m.codigo = datos.materia
JOIN asignacion_materias a ON a.id_curso_paralelo = cp.id_curso_paralelo AND a.id_materia = m.id_materia
JOIN criterios_evaluacion ce ON ce.id_asignacion = a.id_asignacion AND ce.id_trimestre = tr.id_trimestre AND ce.nombre_actividad = datos.actividad
ON DUPLICATE KEY UPDATE
    nota_obtenida = VALUES(nota_obtenida),
    observacion = VALUES(observacion);

INSERT INTO notas_trimestrales
    (id_matricula, id_asignacion, id_trimestre, nota_final_trimestre, estado, fecha_cierre)
SELECT ma.id_matricula, a.id_asignacion, tr.id_trimestre, datos.nota, datos.estado, datos.fecha_cierre
FROM (
    SELECT 'DEMO-EST-001' AS ci, 2025 AS anio, '1' AS trimestre, '1ro de Primaria' AS grado, 'DEMO-COM' AS materia, 82.00 AS nota, 'PUBLICADA' AS estado, '2025-05-09 16:00:00' AS fecha_cierre
    UNION ALL SELECT 'DEMO-EST-002', 2025, '1', '1ro de Primaria', 'DEMO-COM', 91.00, 'PUBLICADA', '2025-05-09 16:00:00'
    UNION ALL SELECT 'DEMO-EST-003', 2025, '1', '1ro de Primaria', 'DEMO-COM', 76.00, 'PUBLICADA', '2025-05-09 16:00:00'
    UNION ALL SELECT 'DEMO-EST-001', 2026, '3', '2do de Primaria', 'DEMO-COM', 0.00, 'BORRADOR', NULL
) AS datos
JOIN estudiantes e ON e.ci = datos.ci
JOIN gestiones ge ON ge.anio = datos.anio
JOIN trimestres tr ON tr.id_gestion = ge.id_gestion AND tr.numero = datos.trimestre
JOIN grados gr ON gr.nombre = datos.grado
JOIN cursos_paralelos cp ON cp.id_gestion = ge.id_gestion AND cp.id_grado = gr.id_grado AND cp.paralelo = 'A'
JOIN matriculas ma ON ma.id_estudiante = e.id_estudiante AND ma.id_curso_paralelo = cp.id_curso_paralelo
JOIN materias m ON m.codigo = datos.materia
JOIN asignacion_materias a ON a.id_curso_paralelo = cp.id_curso_paralelo AND a.id_materia = m.id_materia
ON DUPLICATE KEY UPDATE
    nota_final_trimestre = VALUES(nota_final_trimestre),
    estado = VALUES(estado),
    fecha_cierre = VALUES(fecha_cierre);

COMMIT;
