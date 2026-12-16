CREATE DATABASE IF NOT EXISTS colegio_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE colegio_db;

-- ==========================================================
-- 1. GESTIÓN ACADÉMICA Y ESTRUCTURA DE CURSOS
-- ==========================================================

CREATE TABLE gestiones (
    id_gestion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    anio YEAR NOT NULL UNIQUE,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('PLANIFICACION', 'ACTIVA', 'CERRADA') NOT NULL DEFAULT 'ACTIVA'
) ENGINE=InnoDB;

CREATE TABLE niveles (
    id_nivel TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE -- Ej: Inicial, Primaria, Secundaria
) ENGINE=InnoDB;

CREATE TABLE grados (
    id_grado SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_nivel TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(50) NOT NULL, -- Ej: 1ro de Primaria, 6to de Secundaria
    orden TINYINT UNSIGNED NOT NULL,
    FOREIGN KEY (id_nivel) REFERENCES niveles(id_nivel) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cursos_paralelos (
    id_curso_paralelo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_gestion INT UNSIGNED NOT NULL,
    id_grado SMALLINT UNSIGNED NOT NULL,
    paralelo ENUM('A', 'B', 'C', 'D') NOT NULL,
    turno ENUM('MANANA', 'TARDE', 'NOCHE') NOT NULL DEFAULT 'MANANA',
    cupo_maximo TINYINT UNSIGNED DEFAULT 35,
    UNIQUE KEY uk_gestion_grado_paralelo (id_gestion, id_grado, paralelo, turno),
    FOREIGN KEY (id_gestion) REFERENCES gestiones(id_gestion) ON UPDATE CASCADE,
    FOREIGN KEY (id_grado) REFERENCES grados(id_grado) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 2. PERSONAS: ESTUDIANTES, TUTORES Y DOCENTES
-- ==========================================================

CREATE TABLE estudiantes (
    id_estudiante INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_rude VARCHAR(30) UNIQUE, -- Código único estudiantil
    ci VARCHAR(20) UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(60) NOT NULL,
    apellido_materno VARCHAR(60),
    fecha_nacimiento DATE NOT NULL,
    genero ENUM('M', 'F', 'OTRO') NOT NULL,
    direccion VARCHAR(255),
    telefono_emergencia VARCHAR(25),
    estado ENUM('ACTIVO', 'RETIRADO', 'GRADUADO', 'SUSPENDIDO') NOT NULL DEFAULT 'ACTIVO',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tutores (
    id_tutor INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ci VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(60) NOT NULL,
    apellido_materno VARCHAR(60),
    telefono_principal VARCHAR(25) NOT NULL,
    telefono_secundario VARCHAR(25),
    correo VARCHAR(120),
    ocupacion VARCHAR(100),
    direccion VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE estudiante_tutor (
    id_estudiante INT UNSIGNED NOT NULL,
    id_tutor INT UNSIGNED NOT NULL,
    parentesco ENUM('PADRE', 'MADRE', 'ABUELO_A', 'TIO_A', 'APODERADO_LEGAL', 'OTRO') NOT NULL,
    es_contacto_principal BOOLEAN NOT NULL DEFAULT FALSE,
    vive_con_estudiante BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id_estudiante, id_tutor),
    FOREIGN KEY (id_estudiante) REFERENCES estudiantes(id_estudiante) ON DELETE CASCADE,
    FOREIGN KEY (id_tutor) REFERENCES tutores(id_tutor) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE docentes (
    id_docente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ci VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(60) NOT NULL,
    apellido_materno VARCHAR(60),
    especialidad VARCHAR(100),
    telefono VARCHAR(25) NOT NULL,
    correo VARCHAR(120) UNIQUE,
    estado ENUM('ACTIVO', 'INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    fecha_contratacion DATE
) ENGINE=InnoDB;

-- ==========================================================
-- 3. INSCRIPCIONES / MATRÍCULAS (NUEVOS VS. ANTIGUOS)
-- ==========================================================

CREATE TABLE matriculas (
    id_matricula INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_estudiante INT UNSIGNED NOT NULL,
    id_curso_paralelo INT UNSIGNED NOT NULL,
    tipo_ingreso ENUM('NUEVO', 'ANTIGUO', 'TRASLADO') NOT NULL,
    fecha_matricula DATE NOT NULL,
    estado_matricula ENUM('INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO') NOT NULL DEFAULT 'INSCRITO',
    observaciones TEXT,
    UNIQUE KEY uk_estudiante_curso (id_estudiante, id_curso_paralelo),
    FOREIGN KEY (id_estudiante) REFERENCES estudiantes(id_estudiante) ON UPDATE CASCADE,
    FOREIGN KEY (id_curso_paralelo) REFERENCES cursos_paralelos(id_curso_paralelo) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 4. MATERIAS Y ASIGNACIÓN DOCENTE
-- ==========================================================

CREATE TABLE materias (
    id_materia SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    area VARCHAR(80) -- Ej: Ciencias Exactas, Comunicación y Lenguajes
) ENGINE=InnoDB;

CREATE TABLE asignacion_materias (
    id_asignacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_curso_paralelo INT UNSIGNED NOT NULL,
    id_materia SMALLINT UNSIGNED NOT NULL,
    id_docente INT UNSIGNED NOT NULL,
    horas_semanales TINYINT UNSIGNED DEFAULT 2,
    UNIQUE KEY uk_curso_materia (id_curso_paralelo, id_materia),
    FOREIGN KEY (id_curso_paralelo) REFERENCES cursos_paralelos(id_curso_paralelo) ON UPDATE CASCADE,
    FOREIGN KEY (id_materia) REFERENCES materias(id_materia) ON UPDATE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 5. EVALUACIÓN TRIMESTRAL Y DETALLE PERSONALIZADO DEL DOCENTE
-- ==========================================================

CREATE TABLE trimestres (
    id_trimestre INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_gestion INT UNSIGNED NOT NULL,
    numero ENUM('1', '2', '3') NOT NULL,
    nombre VARCHAR(40) NOT NULL, -- Ej: Primer Trimestre
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('ABIERTO', 'CERRADO') NOT NULL DEFAULT 'ABIERTO',
    UNIQUE KEY uk_gestion_trimestre (id_gestion, numero),
    FOREIGN KEY (id_gestion) REFERENCES gestiones(id_gestion) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Criterios extendidos que cada docente define libremente para su materia y trimestre
CREATE TABLE criterios_evaluacion (
    id_criterio INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_asignacion INT UNSIGNED NOT NULL,
    id_trimestre INT UNSIGNED NOT NULL,
    nombre_actividad VARCHAR(100) NOT NULL, -- Ej: Examen Parcial 1, Práctica de Laboratorio
    dimension VARCHAR(50), -- Opcional: Ej. Ser, Saber, Hacer, Decidir
    puntaje_maximo DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    ponderacion DECIMAL(5,2) NOT NULL, -- Porcentaje sobre el trimestre (ej: 35.00%)
    fecha_evaluacion DATE,
    FOREIGN KEY (id_asignacion) REFERENCES asignacion_materias(id_asignacion) ON DELETE CASCADE,
    FOREIGN KEY (id_trimestre) REFERENCES trimestres(id_trimestre) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notas granulares por cada actividad creada por el docente
CREATE TABLE detalle_notas (
    id_detalle_nota BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_matricula INT UNSIGNED NOT NULL,
    id_criterio INT UNSIGNED NOT NULL,
    nota_obtenida DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    observacion VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_matricula_criterio (id_matricula, id_criterio),
    FOREIGN KEY (id_matricula) REFERENCES matriculas(id_matricula) ON DELETE CASCADE,
    FOREIGN KEY (id_criterio) REFERENCES criterios_evaluacion(id_criterio) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nota consolidada oficial del trimestre (para boletines / libretas)
CREATE TABLE notas_trimestrales (
    id_nota_trimestral BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_matricula INT UNSIGNED NOT NULL,
    id_asignacion INT UNSIGNED NOT NULL,
    id_trimestre INT UNSIGNED NOT NULL,
    nota_final_trimestre DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    estado ENUM('BORRADOR', 'PUBLICADA') NOT NULL DEFAULT 'BORRADOR',
    fecha_cierre TIMESTAMP NULL,
    UNIQUE KEY uk_matricula_asignacion_trimestre (id_matricula, id_asignacion, id_trimestre),
    FOREIGN KEY (id_matricula) REFERENCES matriculas(id_matricula) ON DELETE CASCADE,
    FOREIGN KEY (id_asignacion) REFERENCES asignacion_materias(id_asignacion) ON DELETE CASCADE,
    FOREIGN KEY (id_trimestre) REFERENCES trimestres(id_trimestre) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 6. ÍNDICES ADICIONALES PARA CONSULTAS RÁPIDAS
-- ==========================================================

CREATE INDEX idx_estudiantes_apellidos ON estudiantes(apellido_paterno, apellido_materno);
CREATE INDEX idx_tutores_apellidos ON tutores(apellido_paterno, apellido_materno);
CREATE INDEX idx_matriculas_tipo ON matriculas(tipo_ingreso);

-- ==========================================================
-- 7. USUARIOS DEL SISTEMA (AUTENTICACIÓN)
-- ==========================================================

CREATE TABLE usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ci VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('ADMIN', 'SECRETARIA', 'DOCENTE') NOT NULL DEFAULT 'SECRETARIA',
    id_docente INT UNSIGNED NULL,
    estado ENUM('ACTIVO', 'INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    ultimo_acceso TIMESTAMP NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Usuario administrador por defecto: CI "admin" / contraseña "Admin123!"
INSERT INTO usuarios (ci, nombres, correo, password_hash, rol, estado) VALUES
('admin', 'Administrador del Sistema', 'admin@colegio.edu.bo',
 '$2y$10$nXrU81JcLYs0piqBOZK27ejYTDfIxPGFVF2VmsyzHMc2pGC7/WnRe',
 'ADMIN', 'ACTIVO');
-- ==========================================================

-- ==========================================================

-- ==========================================================
-- 8. AUDITORÍA DE TABLAS COLEGIO (triggers)
-- ==========================================================
-- Cada INSERT/UPDATE/DELETE en las tablas del sistema escolar
-- genera un registro en auditoria_colegio. El usuario se toma
-- de la variable de sesión @auditor_usuario (la fija
-- conectarColegio() con el CI del usuario en sesión).

CREATE TABLE IF NOT EXISTS auditoria_colegio (
    id_auditoria BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tabla VARCHAR(64) NOT NULL,
    accion ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    id_registro VARCHAR(128) NOT NULL,
    datos_antes JSON NULL,
    datos_despues JSON NULL,
    usuario VARCHAR(120) NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_tabla (tabla, fecha),
    INDEX idx_auditoria_accion (accion, fecha),
    INDEX idx_auditoria_fecha (fecha)
) ENGINE=InnoDB;

-- gestiones
DROP TRIGGER IF EXISTS `aud_gestiones_ai`;
DROP TRIGGER IF EXISTS `aud_gestiones_au`;
DROP TRIGGER IF EXISTS `aud_gestiones_ad`;

CREATE TRIGGER `aud_gestiones_ai` AFTER INSERT ON `gestiones` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('gestiones', 'INSERT', CONCAT_WS('-', NEW.`id_gestion`), JSON_OBJECT('id_gestion', NEW.`id_gestion`, 'anio', NEW.`anio`, 'fecha_inicio', NEW.`fecha_inicio`, 'fecha_fin', NEW.`fecha_fin`, 'estado', NEW.`estado`), @auditor_usuario);

CREATE TRIGGER `aud_gestiones_au` AFTER UPDATE ON `gestiones` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('gestiones', 'UPDATE', CONCAT_WS('-', NEW.`id_gestion`), JSON_OBJECT('id_gestion', OLD.`id_gestion`, 'anio', OLD.`anio`, 'fecha_inicio', OLD.`fecha_inicio`, 'fecha_fin', OLD.`fecha_fin`, 'estado', OLD.`estado`), JSON_OBJECT('id_gestion', NEW.`id_gestion`, 'anio', NEW.`anio`, 'fecha_inicio', NEW.`fecha_inicio`, 'fecha_fin', NEW.`fecha_fin`, 'estado', NEW.`estado`), @auditor_usuario);

CREATE TRIGGER `aud_gestiones_ad` AFTER DELETE ON `gestiones` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('gestiones', 'DELETE', CONCAT_WS('-', OLD.`id_gestion`), JSON_OBJECT('id_gestion', OLD.`id_gestion`, 'anio', OLD.`anio`, 'fecha_inicio', OLD.`fecha_inicio`, 'fecha_fin', OLD.`fecha_fin`, 'estado', OLD.`estado`), @auditor_usuario);

-- trimestres
DROP TRIGGER IF EXISTS `aud_trimestres_ai`;
DROP TRIGGER IF EXISTS `aud_trimestres_au`;
DROP TRIGGER IF EXISTS `aud_trimestres_ad`;

CREATE TRIGGER `aud_trimestres_ai` AFTER INSERT ON `trimestres` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('trimestres', 'INSERT', CONCAT_WS('-', NEW.`id_trimestre`), JSON_OBJECT('id_trimestre', NEW.`id_trimestre`, 'id_gestion', NEW.`id_gestion`, 'numero', NEW.`numero`, 'nombre', NEW.`nombre`, 'fecha_inicio', NEW.`fecha_inicio`, 'fecha_fin', NEW.`fecha_fin`, 'estado', NEW.`estado`), @auditor_usuario);

CREATE TRIGGER `aud_trimestres_au` AFTER UPDATE ON `trimestres` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('trimestres', 'UPDATE', CONCAT_WS('-', NEW.`id_trimestre`), JSON_OBJECT('id_trimestre', OLD.`id_trimestre`, 'id_gestion', OLD.`id_gestion`, 'numero', OLD.`numero`, 'nombre', OLD.`nombre`, 'fecha_inicio', OLD.`fecha_inicio`, 'fecha_fin', OLD.`fecha_fin`, 'estado', OLD.`estado`), JSON_OBJECT('id_trimestre', NEW.`id_trimestre`, 'id_gestion', NEW.`id_gestion`, 'numero', NEW.`numero`, 'nombre', NEW.`nombre`, 'fecha_inicio', NEW.`fecha_inicio`, 'fecha_fin', NEW.`fecha_fin`, 'estado', NEW.`estado`), @auditor_usuario);

CREATE TRIGGER `aud_trimestres_ad` AFTER DELETE ON `trimestres` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('trimestres', 'DELETE', CONCAT_WS('-', OLD.`id_trimestre`), JSON_OBJECT('id_trimestre', OLD.`id_trimestre`, 'id_gestion', OLD.`id_gestion`, 'numero', OLD.`numero`, 'nombre', OLD.`nombre`, 'fecha_inicio', OLD.`fecha_inicio`, 'fecha_fin', OLD.`fecha_fin`, 'estado', OLD.`estado`), @auditor_usuario);

-- niveles
DROP TRIGGER IF EXISTS `aud_niveles_ai`;
DROP TRIGGER IF EXISTS `aud_niveles_au`;
DROP TRIGGER IF EXISTS `aud_niveles_ad`;

CREATE TRIGGER `aud_niveles_ai` AFTER INSERT ON `niveles` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('niveles', 'INSERT', CONCAT_WS('-', NEW.`id_nivel`), JSON_OBJECT('id_nivel', NEW.`id_nivel`, 'nombre', NEW.`nombre`), @auditor_usuario);

CREATE TRIGGER `aud_niveles_au` AFTER UPDATE ON `niveles` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('niveles', 'UPDATE', CONCAT_WS('-', NEW.`id_nivel`), JSON_OBJECT('id_nivel', OLD.`id_nivel`, 'nombre', OLD.`nombre`), JSON_OBJECT('id_nivel', NEW.`id_nivel`, 'nombre', NEW.`nombre`), @auditor_usuario);

CREATE TRIGGER `aud_niveles_ad` AFTER DELETE ON `niveles` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('niveles', 'DELETE', CONCAT_WS('-', OLD.`id_nivel`), JSON_OBJECT('id_nivel', OLD.`id_nivel`, 'nombre', OLD.`nombre`), @auditor_usuario);

-- grados
DROP TRIGGER IF EXISTS `aud_grados_ai`;
DROP TRIGGER IF EXISTS `aud_grados_au`;
DROP TRIGGER IF EXISTS `aud_grados_ad`;

CREATE TRIGGER `aud_grados_ai` AFTER INSERT ON `grados` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('grados', 'INSERT', CONCAT_WS('-', NEW.`id_grado`), JSON_OBJECT('id_grado', NEW.`id_grado`, 'id_nivel', NEW.`id_nivel`, 'nombre', NEW.`nombre`, 'orden', NEW.`orden`), @auditor_usuario);

CREATE TRIGGER `aud_grados_au` AFTER UPDATE ON `grados` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('grados', 'UPDATE', CONCAT_WS('-', NEW.`id_grado`), JSON_OBJECT('id_grado', OLD.`id_grado`, 'id_nivel', OLD.`id_nivel`, 'nombre', OLD.`nombre`, 'orden', OLD.`orden`), JSON_OBJECT('id_grado', NEW.`id_grado`, 'id_nivel', NEW.`id_nivel`, 'nombre', NEW.`nombre`, 'orden', NEW.`orden`), @auditor_usuario);

CREATE TRIGGER `aud_grados_ad` AFTER DELETE ON `grados` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('grados', 'DELETE', CONCAT_WS('-', OLD.`id_grado`), JSON_OBJECT('id_grado', OLD.`id_grado`, 'id_nivel', OLD.`id_nivel`, 'nombre', OLD.`nombre`, 'orden', OLD.`orden`), @auditor_usuario);

-- cursos_paralelos
DROP TRIGGER IF EXISTS `aud_cursos_paralelos_ai`;
DROP TRIGGER IF EXISTS `aud_cursos_paralelos_au`;
DROP TRIGGER IF EXISTS `aud_cursos_paralelos_ad`;

CREATE TRIGGER `aud_cursos_paralelos_ai` AFTER INSERT ON `cursos_paralelos` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('cursos_paralelos', 'INSERT', CONCAT_WS('-', NEW.`id_curso_paralelo`), JSON_OBJECT('id_curso_paralelo', NEW.`id_curso_paralelo`, 'id_gestion', NEW.`id_gestion`, 'id_grado', NEW.`id_grado`, 'paralelo', NEW.`paralelo`, 'turno', NEW.`turno`, 'cupo_maximo', NEW.`cupo_maximo`), @auditor_usuario);

CREATE TRIGGER `aud_cursos_paralelos_au` AFTER UPDATE ON `cursos_paralelos` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('cursos_paralelos', 'UPDATE', CONCAT_WS('-', NEW.`id_curso_paralelo`), JSON_OBJECT('id_curso_paralelo', OLD.`id_curso_paralelo`, 'id_gestion', OLD.`id_gestion`, 'id_grado', OLD.`id_grado`, 'paralelo', OLD.`paralelo`, 'turno', OLD.`turno`, 'cupo_maximo', OLD.`cupo_maximo`), JSON_OBJECT('id_curso_paralelo', NEW.`id_curso_paralelo`, 'id_gestion', NEW.`id_gestion`, 'id_grado', NEW.`id_grado`, 'paralelo', NEW.`paralelo`, 'turno', NEW.`turno`, 'cupo_maximo', NEW.`cupo_maximo`), @auditor_usuario);

CREATE TRIGGER `aud_cursos_paralelos_ad` AFTER DELETE ON `cursos_paralelos` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('cursos_paralelos', 'DELETE', CONCAT_WS('-', OLD.`id_curso_paralelo`), JSON_OBJECT('id_curso_paralelo', OLD.`id_curso_paralelo`, 'id_gestion', OLD.`id_gestion`, 'id_grado', OLD.`id_grado`, 'paralelo', OLD.`paralelo`, 'turno', OLD.`turno`, 'cupo_maximo', OLD.`cupo_maximo`), @auditor_usuario);

-- estudiantes
DROP TRIGGER IF EXISTS `aud_estudiantes_ai`;
DROP TRIGGER IF EXISTS `aud_estudiantes_au`;
DROP TRIGGER IF EXISTS `aud_estudiantes_ad`;

CREATE TRIGGER `aud_estudiantes_ai` AFTER INSERT ON `estudiantes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('estudiantes', 'INSERT', CONCAT_WS('-', NEW.`id_estudiante`), JSON_OBJECT('id_estudiante', NEW.`id_estudiante`, 'codigo_rude', NEW.`codigo_rude`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'fecha_nacimiento', NEW.`fecha_nacimiento`, 'genero', NEW.`genero`, 'direccion', NEW.`direccion`, 'telefono_emergencia', NEW.`telefono_emergencia`, 'estado', NEW.`estado`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_estudiantes_au` AFTER UPDATE ON `estudiantes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('estudiantes', 'UPDATE', CONCAT_WS('-', NEW.`id_estudiante`), JSON_OBJECT('id_estudiante', OLD.`id_estudiante`, 'codigo_rude', OLD.`codigo_rude`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'fecha_nacimiento', OLD.`fecha_nacimiento`, 'genero', OLD.`genero`, 'direccion', OLD.`direccion`, 'telefono_emergencia', OLD.`telefono_emergencia`, 'estado', OLD.`estado`, 'fecha_registro', OLD.`fecha_registro`), JSON_OBJECT('id_estudiante', NEW.`id_estudiante`, 'codigo_rude', NEW.`codigo_rude`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'fecha_nacimiento', NEW.`fecha_nacimiento`, 'genero', NEW.`genero`, 'direccion', NEW.`direccion`, 'telefono_emergencia', NEW.`telefono_emergencia`, 'estado', NEW.`estado`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_estudiantes_ad` AFTER DELETE ON `estudiantes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('estudiantes', 'DELETE', CONCAT_WS('-', OLD.`id_estudiante`), JSON_OBJECT('id_estudiante', OLD.`id_estudiante`, 'codigo_rude', OLD.`codigo_rude`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'fecha_nacimiento', OLD.`fecha_nacimiento`, 'genero', OLD.`genero`, 'direccion', OLD.`direccion`, 'telefono_emergencia', OLD.`telefono_emergencia`, 'estado', OLD.`estado`, 'fecha_registro', OLD.`fecha_registro`), @auditor_usuario);

-- tutores
DROP TRIGGER IF EXISTS `aud_tutores_ai`;
DROP TRIGGER IF EXISTS `aud_tutores_au`;
DROP TRIGGER IF EXISTS `aud_tutores_ad`;

CREATE TRIGGER `aud_tutores_ai` AFTER INSERT ON `tutores` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('tutores', 'INSERT', CONCAT_WS('-', NEW.`id_tutor`), JSON_OBJECT('id_tutor', NEW.`id_tutor`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'telefono_principal', NEW.`telefono_principal`, 'telefono_secundario', NEW.`telefono_secundario`, 'correo', NEW.`correo`, 'ocupacion', NEW.`ocupacion`, 'direccion', NEW.`direccion`), @auditor_usuario);

CREATE TRIGGER `aud_tutores_au` AFTER UPDATE ON `tutores` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('tutores', 'UPDATE', CONCAT_WS('-', NEW.`id_tutor`), JSON_OBJECT('id_tutor', OLD.`id_tutor`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'telefono_principal', OLD.`telefono_principal`, 'telefono_secundario', OLD.`telefono_secundario`, 'correo', OLD.`correo`, 'ocupacion', OLD.`ocupacion`, 'direccion', OLD.`direccion`), JSON_OBJECT('id_tutor', NEW.`id_tutor`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'telefono_principal', NEW.`telefono_principal`, 'telefono_secundario', NEW.`telefono_secundario`, 'correo', NEW.`correo`, 'ocupacion', NEW.`ocupacion`, 'direccion', NEW.`direccion`), @auditor_usuario);

CREATE TRIGGER `aud_tutores_ad` AFTER DELETE ON `tutores` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('tutores', 'DELETE', CONCAT_WS('-', OLD.`id_tutor`), JSON_OBJECT('id_tutor', OLD.`id_tutor`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'telefono_principal', OLD.`telefono_principal`, 'telefono_secundario', OLD.`telefono_secundario`, 'correo', OLD.`correo`, 'ocupacion', OLD.`ocupacion`, 'direccion', OLD.`direccion`), @auditor_usuario);

-- estudiante_tutor
DROP TRIGGER IF EXISTS `aud_estudiante_tutor_ai`;
DROP TRIGGER IF EXISTS `aud_estudiante_tutor_au`;
DROP TRIGGER IF EXISTS `aud_estudiante_tutor_ad`;

CREATE TRIGGER `aud_estudiante_tutor_ai` AFTER INSERT ON `estudiante_tutor` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('estudiante_tutor', 'INSERT', CONCAT_WS('-', NEW.`id_estudiante`, NEW.`id_tutor`), JSON_OBJECT('id_estudiante', NEW.`id_estudiante`, 'id_tutor', NEW.`id_tutor`, 'parentesco', NEW.`parentesco`, 'es_contacto_principal', NEW.`es_contacto_principal`, 'vive_con_estudiante', NEW.`vive_con_estudiante`), @auditor_usuario);

CREATE TRIGGER `aud_estudiante_tutor_au` AFTER UPDATE ON `estudiante_tutor` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('estudiante_tutor', 'UPDATE', CONCAT_WS('-', NEW.`id_estudiante`, NEW.`id_tutor`), JSON_OBJECT('id_estudiante', OLD.`id_estudiante`, 'id_tutor', OLD.`id_tutor`, 'parentesco', OLD.`parentesco`, 'es_contacto_principal', OLD.`es_contacto_principal`, 'vive_con_estudiante', OLD.`vive_con_estudiante`), JSON_OBJECT('id_estudiante', NEW.`id_estudiante`, 'id_tutor', NEW.`id_tutor`, 'parentesco', NEW.`parentesco`, 'es_contacto_principal', NEW.`es_contacto_principal`, 'vive_con_estudiante', NEW.`vive_con_estudiante`), @auditor_usuario);

CREATE TRIGGER `aud_estudiante_tutor_ad` AFTER DELETE ON `estudiante_tutor` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('estudiante_tutor', 'DELETE', CONCAT_WS('-', OLD.`id_estudiante`, OLD.`id_tutor`), JSON_OBJECT('id_estudiante', OLD.`id_estudiante`, 'id_tutor', OLD.`id_tutor`, 'parentesco', OLD.`parentesco`, 'es_contacto_principal', OLD.`es_contacto_principal`, 'vive_con_estudiante', OLD.`vive_con_estudiante`), @auditor_usuario);

-- matriculas
DROP TRIGGER IF EXISTS `aud_matriculas_ai`;
DROP TRIGGER IF EXISTS `aud_matriculas_au`;
DROP TRIGGER IF EXISTS `aud_matriculas_ad`;

CREATE TRIGGER `aud_matriculas_ai` AFTER INSERT ON `matriculas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('matriculas', 'INSERT', CONCAT_WS('-', NEW.`id_matricula`), JSON_OBJECT('id_matricula', NEW.`id_matricula`, 'id_estudiante', NEW.`id_estudiante`, 'id_curso_paralelo', NEW.`id_curso_paralelo`, 'tipo_ingreso', NEW.`tipo_ingreso`, 'fecha_matricula', NEW.`fecha_matricula`, 'estado_matricula', NEW.`estado_matricula`, 'observaciones', NEW.`observaciones`), @auditor_usuario);

CREATE TRIGGER `aud_matriculas_au` AFTER UPDATE ON `matriculas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('matriculas', 'UPDATE', CONCAT_WS('-', NEW.`id_matricula`), JSON_OBJECT('id_matricula', OLD.`id_matricula`, 'id_estudiante', OLD.`id_estudiante`, 'id_curso_paralelo', OLD.`id_curso_paralelo`, 'tipo_ingreso', OLD.`tipo_ingreso`, 'fecha_matricula', OLD.`fecha_matricula`, 'estado_matricula', OLD.`estado_matricula`, 'observaciones', OLD.`observaciones`), JSON_OBJECT('id_matricula', NEW.`id_matricula`, 'id_estudiante', NEW.`id_estudiante`, 'id_curso_paralelo', NEW.`id_curso_paralelo`, 'tipo_ingreso', NEW.`tipo_ingreso`, 'fecha_matricula', NEW.`fecha_matricula`, 'estado_matricula', NEW.`estado_matricula`, 'observaciones', NEW.`observaciones`), @auditor_usuario);

CREATE TRIGGER `aud_matriculas_ad` AFTER DELETE ON `matriculas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('matriculas', 'DELETE', CONCAT_WS('-', OLD.`id_matricula`), JSON_OBJECT('id_matricula', OLD.`id_matricula`, 'id_estudiante', OLD.`id_estudiante`, 'id_curso_paralelo', OLD.`id_curso_paralelo`, 'tipo_ingreso', OLD.`tipo_ingreso`, 'fecha_matricula', OLD.`fecha_matricula`, 'estado_matricula', OLD.`estado_matricula`, 'observaciones', OLD.`observaciones`), @auditor_usuario);

-- docentes
DROP TRIGGER IF EXISTS `aud_docentes_ai`;
DROP TRIGGER IF EXISTS `aud_docentes_au`;
DROP TRIGGER IF EXISTS `aud_docentes_ad`;

CREATE TRIGGER `aud_docentes_ai` AFTER INSERT ON `docentes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('docentes', 'INSERT', CONCAT_WS('-', NEW.`id_docente`), JSON_OBJECT('id_docente', NEW.`id_docente`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'especialidad', NEW.`especialidad`, 'telefono', NEW.`telefono`, 'correo', NEW.`correo`, 'estado', NEW.`estado`, 'fecha_contratacion', NEW.`fecha_contratacion`), @auditor_usuario);

CREATE TRIGGER `aud_docentes_au` AFTER UPDATE ON `docentes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('docentes', 'UPDATE', CONCAT_WS('-', NEW.`id_docente`), JSON_OBJECT('id_docente', OLD.`id_docente`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'especialidad', OLD.`especialidad`, 'telefono', OLD.`telefono`, 'correo', OLD.`correo`, 'estado', OLD.`estado`, 'fecha_contratacion', OLD.`fecha_contratacion`), JSON_OBJECT('id_docente', NEW.`id_docente`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'apellido_paterno', NEW.`apellido_paterno`, 'apellido_materno', NEW.`apellido_materno`, 'especialidad', NEW.`especialidad`, 'telefono', NEW.`telefono`, 'correo', NEW.`correo`, 'estado', NEW.`estado`, 'fecha_contratacion', NEW.`fecha_contratacion`), @auditor_usuario);

CREATE TRIGGER `aud_docentes_ad` AFTER DELETE ON `docentes` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('docentes', 'DELETE', CONCAT_WS('-', OLD.`id_docente`), JSON_OBJECT('id_docente', OLD.`id_docente`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'apellido_paterno', OLD.`apellido_paterno`, 'apellido_materno', OLD.`apellido_materno`, 'especialidad', OLD.`especialidad`, 'telefono', OLD.`telefono`, 'correo', OLD.`correo`, 'estado', OLD.`estado`, 'fecha_contratacion', OLD.`fecha_contratacion`), @auditor_usuario);

-- materias
DROP TRIGGER IF EXISTS `aud_materias_ai`;
DROP TRIGGER IF EXISTS `aud_materias_au`;
DROP TRIGGER IF EXISTS `aud_materias_ad`;

CREATE TRIGGER `aud_materias_ai` AFTER INSERT ON `materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('materias', 'INSERT', CONCAT_WS('-', NEW.`id_materia`), JSON_OBJECT('id_materia', NEW.`id_materia`, 'codigo', NEW.`codigo`, 'nombre', NEW.`nombre`, 'area', NEW.`area`), @auditor_usuario);

CREATE TRIGGER `aud_materias_au` AFTER UPDATE ON `materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('materias', 'UPDATE', CONCAT_WS('-', NEW.`id_materia`), JSON_OBJECT('id_materia', OLD.`id_materia`, 'codigo', OLD.`codigo`, 'nombre', OLD.`nombre`, 'area', OLD.`area`), JSON_OBJECT('id_materia', NEW.`id_materia`, 'codigo', NEW.`codigo`, 'nombre', NEW.`nombre`, 'area', NEW.`area`), @auditor_usuario);

CREATE TRIGGER `aud_materias_ad` AFTER DELETE ON `materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('materias', 'DELETE', CONCAT_WS('-', OLD.`id_materia`), JSON_OBJECT('id_materia', OLD.`id_materia`, 'codigo', OLD.`codigo`, 'nombre', OLD.`nombre`, 'area', OLD.`area`), @auditor_usuario);

-- asignacion_materias
DROP TRIGGER IF EXISTS `aud_asignacion_materias_ai`;
DROP TRIGGER IF EXISTS `aud_asignacion_materias_au`;
DROP TRIGGER IF EXISTS `aud_asignacion_materias_ad`;

CREATE TRIGGER `aud_asignacion_materias_ai` AFTER INSERT ON `asignacion_materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('asignacion_materias', 'INSERT', CONCAT_WS('-', NEW.`id_asignacion`), JSON_OBJECT('id_asignacion', NEW.`id_asignacion`, 'id_curso_paralelo', NEW.`id_curso_paralelo`, 'id_materia', NEW.`id_materia`, 'id_docente', NEW.`id_docente`, 'horas_semanales', NEW.`horas_semanales`), @auditor_usuario);

CREATE TRIGGER `aud_asignacion_materias_au` AFTER UPDATE ON `asignacion_materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('asignacion_materias', 'UPDATE', CONCAT_WS('-', NEW.`id_asignacion`), JSON_OBJECT('id_asignacion', OLD.`id_asignacion`, 'id_curso_paralelo', OLD.`id_curso_paralelo`, 'id_materia', OLD.`id_materia`, 'id_docente', OLD.`id_docente`, 'horas_semanales', OLD.`horas_semanales`), JSON_OBJECT('id_asignacion', NEW.`id_asignacion`, 'id_curso_paralelo', NEW.`id_curso_paralelo`, 'id_materia', NEW.`id_materia`, 'id_docente', NEW.`id_docente`, 'horas_semanales', NEW.`horas_semanales`), @auditor_usuario);

CREATE TRIGGER `aud_asignacion_materias_ad` AFTER DELETE ON `asignacion_materias` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('asignacion_materias', 'DELETE', CONCAT_WS('-', OLD.`id_asignacion`), JSON_OBJECT('id_asignacion', OLD.`id_asignacion`, 'id_curso_paralelo', OLD.`id_curso_paralelo`, 'id_materia', OLD.`id_materia`, 'id_docente', OLD.`id_docente`, 'horas_semanales', OLD.`horas_semanales`), @auditor_usuario);

-- criterios_evaluacion
DROP TRIGGER IF EXISTS `aud_criterios_evaluacion_ai`;
DROP TRIGGER IF EXISTS `aud_criterios_evaluacion_au`;
DROP TRIGGER IF EXISTS `aud_criterios_evaluacion_ad`;

CREATE TRIGGER `aud_criterios_evaluacion_ai` AFTER INSERT ON `criterios_evaluacion` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('criterios_evaluacion', 'INSERT', CONCAT_WS('-', NEW.`id_criterio`), JSON_OBJECT('id_criterio', NEW.`id_criterio`, 'id_asignacion', NEW.`id_asignacion`, 'id_trimestre', NEW.`id_trimestre`, 'nombre_actividad', NEW.`nombre_actividad`, 'dimension', NEW.`dimension`, 'puntaje_maximo', NEW.`puntaje_maximo`, 'ponderacion', NEW.`ponderacion`, 'fecha_evaluacion', NEW.`fecha_evaluacion`), @auditor_usuario);

CREATE TRIGGER `aud_criterios_evaluacion_au` AFTER UPDATE ON `criterios_evaluacion` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('criterios_evaluacion', 'UPDATE', CONCAT_WS('-', NEW.`id_criterio`), JSON_OBJECT('id_criterio', OLD.`id_criterio`, 'id_asignacion', OLD.`id_asignacion`, 'id_trimestre', OLD.`id_trimestre`, 'nombre_actividad', OLD.`nombre_actividad`, 'dimension', OLD.`dimension`, 'puntaje_maximo', OLD.`puntaje_maximo`, 'ponderacion', OLD.`ponderacion`, 'fecha_evaluacion', OLD.`fecha_evaluacion`), JSON_OBJECT('id_criterio', NEW.`id_criterio`, 'id_asignacion', NEW.`id_asignacion`, 'id_trimestre', NEW.`id_trimestre`, 'nombre_actividad', NEW.`nombre_actividad`, 'dimension', NEW.`dimension`, 'puntaje_maximo', NEW.`puntaje_maximo`, 'ponderacion', NEW.`ponderacion`, 'fecha_evaluacion', NEW.`fecha_evaluacion`), @auditor_usuario);

CREATE TRIGGER `aud_criterios_evaluacion_ad` AFTER DELETE ON `criterios_evaluacion` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('criterios_evaluacion', 'DELETE', CONCAT_WS('-', OLD.`id_criterio`), JSON_OBJECT('id_criterio', OLD.`id_criterio`, 'id_asignacion', OLD.`id_asignacion`, 'id_trimestre', OLD.`id_trimestre`, 'nombre_actividad', OLD.`nombre_actividad`, 'dimension', OLD.`dimension`, 'puntaje_maximo', OLD.`puntaje_maximo`, 'ponderacion', OLD.`ponderacion`, 'fecha_evaluacion', OLD.`fecha_evaluacion`), @auditor_usuario);

-- detalle_notas
DROP TRIGGER IF EXISTS `aud_detalle_notas_ai`;
DROP TRIGGER IF EXISTS `aud_detalle_notas_au`;
DROP TRIGGER IF EXISTS `aud_detalle_notas_ad`;

CREATE TRIGGER `aud_detalle_notas_ai` AFTER INSERT ON `detalle_notas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('detalle_notas', 'INSERT', CONCAT_WS('-', NEW.`id_detalle_nota`), JSON_OBJECT('id_detalle_nota', NEW.`id_detalle_nota`, 'id_matricula', NEW.`id_matricula`, 'id_criterio', NEW.`id_criterio`, 'nota_obtenida', NEW.`nota_obtenida`, 'observacion', NEW.`observacion`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_detalle_notas_au` AFTER UPDATE ON `detalle_notas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('detalle_notas', 'UPDATE', CONCAT_WS('-', NEW.`id_detalle_nota`), JSON_OBJECT('id_detalle_nota', OLD.`id_detalle_nota`, 'id_matricula', OLD.`id_matricula`, 'id_criterio', OLD.`id_criterio`, 'nota_obtenida', OLD.`nota_obtenida`, 'observacion', OLD.`observacion`, 'fecha_registro', OLD.`fecha_registro`), JSON_OBJECT('id_detalle_nota', NEW.`id_detalle_nota`, 'id_matricula', NEW.`id_matricula`, 'id_criterio', NEW.`id_criterio`, 'nota_obtenida', NEW.`nota_obtenida`, 'observacion', NEW.`observacion`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_detalle_notas_ad` AFTER DELETE ON `detalle_notas` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('detalle_notas', 'DELETE', CONCAT_WS('-', OLD.`id_detalle_nota`), JSON_OBJECT('id_detalle_nota', OLD.`id_detalle_nota`, 'id_matricula', OLD.`id_matricula`, 'id_criterio', OLD.`id_criterio`, 'nota_obtenida', OLD.`nota_obtenida`, 'observacion', OLD.`observacion`, 'fecha_registro', OLD.`fecha_registro`), @auditor_usuario);

-- notas_trimestrales
DROP TRIGGER IF EXISTS `aud_notas_trimestrales_ai`;
DROP TRIGGER IF EXISTS `aud_notas_trimestrales_au`;
DROP TRIGGER IF EXISTS `aud_notas_trimestrales_ad`;

CREATE TRIGGER `aud_notas_trimestrales_ai` AFTER INSERT ON `notas_trimestrales` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('notas_trimestrales', 'INSERT', CONCAT_WS('-', NEW.`id_nota_trimestral`), JSON_OBJECT('id_nota_trimestral', NEW.`id_nota_trimestral`, 'id_matricula', NEW.`id_matricula`, 'id_asignacion', NEW.`id_asignacion`, 'id_trimestre', NEW.`id_trimestre`, 'nota_final_trimestre', NEW.`nota_final_trimestre`, 'estado', NEW.`estado`, 'fecha_cierre', NEW.`fecha_cierre`), @auditor_usuario);

CREATE TRIGGER `aud_notas_trimestrales_au` AFTER UPDATE ON `notas_trimestrales` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('notas_trimestrales', 'UPDATE', CONCAT_WS('-', NEW.`id_nota_trimestral`), JSON_OBJECT('id_nota_trimestral', OLD.`id_nota_trimestral`, 'id_matricula', OLD.`id_matricula`, 'id_asignacion', OLD.`id_asignacion`, 'id_trimestre', OLD.`id_trimestre`, 'nota_final_trimestre', OLD.`nota_final_trimestre`, 'estado', OLD.`estado`, 'fecha_cierre', OLD.`fecha_cierre`), JSON_OBJECT('id_nota_trimestral', NEW.`id_nota_trimestral`, 'id_matricula', NEW.`id_matricula`, 'id_asignacion', NEW.`id_asignacion`, 'id_trimestre', NEW.`id_trimestre`, 'nota_final_trimestre', NEW.`nota_final_trimestre`, 'estado', NEW.`estado`, 'fecha_cierre', NEW.`fecha_cierre`), @auditor_usuario);

CREATE TRIGGER `aud_notas_trimestrales_ad` AFTER DELETE ON `notas_trimestrales` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('notas_trimestrales', 'DELETE', CONCAT_WS('-', OLD.`id_nota_trimestral`), JSON_OBJECT('id_nota_trimestral', OLD.`id_nota_trimestral`, 'id_matricula', OLD.`id_matricula`, 'id_asignacion', OLD.`id_asignacion`, 'id_trimestre', OLD.`id_trimestre`, 'nota_final_trimestre', OLD.`nota_final_trimestre`, 'estado', OLD.`estado`, 'fecha_cierre', OLD.`fecha_cierre`), @auditor_usuario);

-- usuarios
DROP TRIGGER IF EXISTS `aud_usuarios_ai`;
DROP TRIGGER IF EXISTS `aud_usuarios_au`;
DROP TRIGGER IF EXISTS `aud_usuarios_ad`;

CREATE TRIGGER `aud_usuarios_ai` AFTER INSERT ON `usuarios` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_despues, usuario)
    VALUES ('usuarios', 'INSERT', CONCAT_WS('-', NEW.`id_usuario`), JSON_OBJECT('id_usuario', NEW.`id_usuario`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'correo', NEW.`correo`, 'password_hash', NEW.`password_hash`, 'rol', NEW.`rol`, 'id_docente', NEW.`id_docente`, 'estado', NEW.`estado`, 'ultimo_acceso', NEW.`ultimo_acceso`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_usuarios_au` AFTER UPDATE ON `usuarios` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
    VALUES ('usuarios', 'UPDATE', CONCAT_WS('-', NEW.`id_usuario`), JSON_OBJECT('id_usuario', OLD.`id_usuario`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'correo', OLD.`correo`, 'password_hash', OLD.`password_hash`, 'rol', OLD.`rol`, 'id_docente', OLD.`id_docente`, 'estado', OLD.`estado`, 'ultimo_acceso', OLD.`ultimo_acceso`, 'fecha_registro', OLD.`fecha_registro`), JSON_OBJECT('id_usuario', NEW.`id_usuario`, 'ci', NEW.`ci`, 'nombres', NEW.`nombres`, 'correo', NEW.`correo`, 'password_hash', NEW.`password_hash`, 'rol', NEW.`rol`, 'id_docente', NEW.`id_docente`, 'estado', NEW.`estado`, 'ultimo_acceso', NEW.`ultimo_acceso`, 'fecha_registro', NEW.`fecha_registro`), @auditor_usuario);

CREATE TRIGGER `aud_usuarios_ad` AFTER DELETE ON `usuarios` FOR EACH ROW
    INSERT INTO auditoria_colegio (tabla, accion, id_registro, datos_antes, usuario)
    VALUES ('usuarios', 'DELETE', CONCAT_WS('-', OLD.`id_usuario`), JSON_OBJECT('id_usuario', OLD.`id_usuario`, 'ci', OLD.`ci`, 'nombres', OLD.`nombres`, 'correo', OLD.`correo`, 'password_hash', OLD.`password_hash`, 'rol', OLD.`rol`, 'id_docente', OLD.`id_docente`, 'estado', OLD.`estado`, 'ultimo_acceso', OLD.`ultimo_acceso`, 'fecha_registro', OLD.`fecha_registro`), @auditor_usuario);

