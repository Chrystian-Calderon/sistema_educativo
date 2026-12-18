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

-- ==========================================================

-- ==========================================================
-- 8. AUDITORÍA DE TABLAS COLEGIO (triggers)
-- ==========================================================
-- Cada INSERT/UPDATE/DELETE en las tablas del sistema escolar
-- genera un registro en auditoria_colegio. El usuario se toma
-- de la variable de sesión @auditor_usuario (la fija
-- conectar() con el CI del usuario en sesión).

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