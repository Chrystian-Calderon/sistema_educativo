USE colegio_db;

DROP PROCEDURE IF EXISTS sp_guardar_criterio;
DROP PROCEDURE IF EXISTS sp_eliminar_criterio;
DROP PROCEDURE IF EXISTS sp_guardar_detalle_nota;
DROP PROCEDURE IF EXISTS sp_guardar_nota_borrador;
DROP PROCEDURE IF EXISTS sp_publicar_nota;

DELIMITER //

CREATE PROCEDURE sp_guardar_criterio(
    IN p_id_criterio INT UNSIGNED,
    IN p_id_docente INT UNSIGNED,
    IN p_id_asignacion INT UNSIGNED,
    IN p_id_trimestre INT UNSIGNED,
    IN p_nombre VARCHAR(100),
    IN p_dimension VARCHAR(50),
    IN p_puntaje_maximo DECIMAL(5,2),
    IN p_ponderacion DECIMAL(5,2),
    IN p_fecha_evaluacion DATE
)
BEGIN
    DECLARE v_id_gestion INT UNSIGNED;
    DECLARE v_id_gestion_trimestre INT UNSIGNED;
    DECLARE v_estado_trimestre VARCHAR(20);
    DECLARE v_suma DECIMAL(7,2);
    DECLARE v_existe INT DEFAULT 0;
    DECLARE v_id_criterio INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_nombre IS NULL OR CHAR_LENGTH(TRIM(p_nombre)) = 0
       OR p_puntaje_maximo <= 0 OR p_ponderacion <= 0 OR p_ponderacion > 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CRITERIO_INVALIDO';
    END IF;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = p_id_asignacion AND id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:ASIGNACION_NOT_FOUND';
    END IF;
    SELECT cp.id_gestion INTO v_id_gestion
    FROM asignacion_materias a
    JOIN cursos_paralelos cp ON cp.id_curso_paralelo = a.id_curso_paralelo
    WHERE a.id_asignacion = p_id_asignacion AND a.id_docente = p_id_docente
    FOR UPDATE;

    SELECT COUNT(*) INTO v_existe
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre AND id_gestion = v_id_gestion;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_ASIGNACION_INVALIDO';
    END IF;
    SELECT id_gestion, estado INTO v_id_gestion_trimestre, v_estado_trimestre
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre
    FOR UPDATE;
    IF v_estado_trimestre <> 'ABIERTO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:TRIMESTRE_CERRADO';
    END IF;

    IF EXISTS (
        SELECT 1 FROM notas_trimestrales
        WHERE id_asignacion = p_id_asignacion
          AND id_trimestre = p_id_trimestre
          AND estado = 'PUBLICADA'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:NOTAS_PUBLICADAS';
    END IF;

    IF p_id_criterio IS NOT NULL AND p_id_criterio > 0 THEN
        SELECT COUNT(*) INTO v_existe
        FROM criterios_evaluacion
        WHERE id_criterio = p_id_criterio
          AND id_asignacion = p_id_asignacion
          AND id_trimestre = p_id_trimestre;
        IF v_existe = 0 THEN
            SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:CRITERIO_NOT_FOUND';
        END IF;
    END IF;

    SELECT COALESCE(SUM(ponderacion), 0) INTO v_suma
    FROM criterios_evaluacion
    WHERE id_asignacion = p_id_asignacion
      AND id_trimestre = p_id_trimestre
      AND (p_id_criterio IS NULL OR p_id_criterio = 0 OR id_criterio <> p_id_criterio);
    IF ROUND(v_suma + p_ponderacion, 2) > 100.00 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:PONDERACION_EXCEDE_100';
    END IF;

    IF p_id_criterio IS NULL OR p_id_criterio = 0 THEN
        INSERT INTO criterios_evaluacion
            (id_asignacion, id_trimestre, nombre_actividad, dimension, puntaje_maximo, ponderacion, fecha_evaluacion)
        VALUES
            (p_id_asignacion, p_id_trimestre, TRIM(p_nombre), NULLIF(TRIM(p_dimension), ''),
             p_puntaje_maximo, p_ponderacion, p_fecha_evaluacion);
        SET v_id_criterio = LAST_INSERT_ID();
    ELSE
        UPDATE criterios_evaluacion
        SET nombre_actividad = TRIM(p_nombre),
            dimension = NULLIF(TRIM(p_dimension), ''),
            puntaje_maximo = p_puntaje_maximo,
            ponderacion = p_ponderacion,
            fecha_evaluacion = p_fecha_evaluacion
        WHERE id_criterio = p_id_criterio;
        SET v_id_criterio = p_id_criterio;
    END IF;

    COMMIT;
    SELECT v_id_criterio AS id_criterio;
END//

CREATE PROCEDURE sp_eliminar_criterio(
    IN p_id_criterio INT UNSIGNED,
    IN p_id_docente INT UNSIGNED
)
BEGIN
    DECLARE v_id_asignacion INT UNSIGNED;
    DECLARE v_id_trimestre INT UNSIGNED;
    DECLARE v_estado_trimestre VARCHAR(20);
    DECLARE v_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_existe
    FROM criterios_evaluacion ce
    JOIN asignacion_materias a ON a.id_asignacion = ce.id_asignacion
    WHERE ce.id_criterio = p_id_criterio AND a.id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:CRITERIO_NOT_FOUND';
    END IF;
    SELECT id_asignacion, id_trimestre
    INTO v_id_asignacion, v_id_trimestre
    FROM criterios_evaluacion
    WHERE id_criterio = p_id_criterio;

    SELECT COUNT(*) INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = v_id_asignacion AND id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:CRITERIO_NOT_FOUND';
    END IF;
    SELECT id_asignacion INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = v_id_asignacion AND id_docente = p_id_docente
    FOR UPDATE;
    SELECT estado INTO v_estado_trimestre
    FROM trimestres
    WHERE id_trimestre = v_id_trimestre
    FOR UPDATE;
    IF v_estado_trimestre <> 'ABIERTO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:TRIMESTRE_CERRADO';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM criterios_evaluacion
    WHERE id_criterio = p_id_criterio
      AND id_asignacion = v_id_asignacion
      AND id_trimestre = v_id_trimestre;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:CRITERIO_NOT_FOUND';
    END IF;
    SELECT id_criterio INTO v_existe
    FROM criterios_evaluacion
    WHERE id_criterio = p_id_criterio
    FOR UPDATE;

    IF EXISTS (
        SELECT 1 FROM notas_trimestrales
        WHERE id_asignacion = v_id_asignacion
          AND id_trimestre = v_id_trimestre
          AND estado = 'PUBLICADA'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:NOTAS_PUBLICADAS';
    END IF;

    DELETE FROM criterios_evaluacion WHERE id_criterio = p_id_criterio;
    COMMIT;
END//

CREATE PROCEDURE sp_guardar_detalle_nota(
    IN p_id_docente INT UNSIGNED,
    IN p_id_matricula INT UNSIGNED,
    IN p_id_asignacion INT UNSIGNED,
    IN p_id_trimestre INT UNSIGNED,
    IN p_id_criterio INT UNSIGNED,
    IN p_nota DECIMAL(5,2)
)
BEGIN
    DECLARE v_id_curso INT UNSIGNED;
    DECLARE v_id_gestion INT UNSIGNED;
    DECLARE v_estado_trimestre VARCHAR(20);
    DECLARE v_puntaje_maximo DECIMAL(5,2);
    DECLARE v_existe INT DEFAULT 0;
    DECLARE v_transaccion_propia BOOLEAN DEFAULT FALSE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF v_transaccion_propia THEN
            ROLLBACK;
        END IF;
        RESIGNAL;
    END;

    IF @@in_transaction = 0 THEN
        START TRANSACTION;
        SET v_transaccion_propia = TRUE;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = p_id_asignacion AND id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:ASIGNACION_NOT_FOUND';
    END IF;
    SELECT id_curso_paralelo INTO v_id_curso
    FROM asignacion_materias
    WHERE id_asignacion = p_id_asignacion AND id_docente = p_id_docente
    FOR UPDATE;

    SELECT COUNT(*) INTO v_existe
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_NOT_FOUND';
    END IF;
    SELECT id_gestion, estado INTO v_id_gestion, v_estado_trimestre
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre
    FOR UPDATE;
    IF v_estado_trimestre <> 'ABIERTO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:TRIMESTRE_CERRADO';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cursos_paralelos
    WHERE id_curso_paralelo = v_id_curso AND id_gestion = v_id_gestion;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_ASIGNACION_INVALIDO';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM matriculas
    WHERE id_matricula = p_id_matricula AND id_curso_paralelo = v_id_curso;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_ASIGNACION_INVALIDA';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM criterios_evaluacion
    WHERE id_criterio = p_id_criterio
      AND id_asignacion = p_id_asignacion
      AND id_trimestre = p_id_trimestre;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CRITERIO_ASIGNACION_INVALIDO';
    END IF;
    SELECT puntaje_maximo INTO v_puntaje_maximo
    FROM criterios_evaluacion
    WHERE id_criterio = p_id_criterio
    FOR UPDATE;
    IF p_nota < 0 OR p_nota > v_puntaje_maximo THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:NOTA_FUERA_DE_RANGO';
    END IF;

    IF EXISTS (
        SELECT 1 FROM notas_trimestrales
        WHERE id_matricula = p_id_matricula
          AND id_asignacion = p_id_asignacion
          AND id_trimestre = p_id_trimestre
          AND estado = 'PUBLICADA'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:NOTA_PUBLICADA';
    END IF;

    INSERT INTO detalle_notas (id_matricula, id_criterio, nota_obtenida)
    VALUES (p_id_matricula, p_id_criterio, p_nota)
    ON DUPLICATE KEY UPDATE nota_obtenida = VALUES(nota_obtenida);

    IF v_transaccion_propia THEN
        COMMIT;
    END IF;
END//

CREATE PROCEDURE sp_guardar_nota_borrador(
    IN p_id_docente INT UNSIGNED,
    IN p_id_matricula INT UNSIGNED,
    IN p_id_asignacion INT UNSIGNED,
    IN p_id_trimestre INT UNSIGNED,
    IN p_nota_final DECIMAL(5,2)
)
BEGIN
    DECLARE v_id_curso INT UNSIGNED;
    DECLARE v_id_gestion INT UNSIGNED;
    DECLARE v_estado_trimestre VARCHAR(20);
    DECLARE v_existe INT DEFAULT 0;
    DECLARE v_transaccion_propia BOOLEAN DEFAULT FALSE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF v_transaccion_propia THEN
            ROLLBACK;
        END IF;
        RESIGNAL;
    END;

    IF @@in_transaction = 0 THEN
        START TRANSACTION;
        SET v_transaccion_propia = TRUE;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = p_id_asignacion AND id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:ASIGNACION_NOT_FOUND';
    END IF;
    SELECT id_curso_paralelo INTO v_id_curso
    FROM asignacion_materias
    WHERE id_asignacion = p_id_asignacion AND id_docente = p_id_docente
    FOR UPDATE;

    SELECT COUNT(*) INTO v_existe
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_NOT_FOUND';
    END IF;
    SELECT id_gestion, estado INTO v_id_gestion, v_estado_trimestre
    FROM trimestres
    WHERE id_trimestre = p_id_trimestre
    FOR UPDATE;
    IF v_estado_trimestre <> 'ABIERTO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:TRIMESTRE_CERRADO';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cursos_paralelos
    WHERE id_curso_paralelo = v_id_curso AND id_gestion = v_id_gestion;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_ASIGNACION_INVALIDO';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM matriculas
    WHERE id_matricula = p_id_matricula AND id_curso_paralelo = v_id_curso;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_ASIGNACION_INVALIDA';
    END IF;

    IF p_nota_final < 0 OR p_nota_final > 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:NOTA_FUERA_DE_RANGO';
    END IF;

    IF EXISTS (
        SELECT 1 FROM notas_trimestrales
        WHERE id_matricula = p_id_matricula
          AND id_asignacion = p_id_asignacion
          AND id_trimestre = p_id_trimestre
          AND estado = 'PUBLICADA'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:NOTA_PUBLICADA';
    END IF;

    INSERT INTO notas_trimestrales
        (id_matricula, id_asignacion, id_trimestre, nota_final_trimestre, estado)
    VALUES
        (p_id_matricula, p_id_asignacion, p_id_trimestre, p_nota_final, 'BORRADOR')
    ON DUPLICATE KEY UPDATE
        nota_final_trimestre = VALUES(nota_final_trimestre),
        estado = 'BORRADOR';

    IF v_transaccion_propia THEN
        COMMIT;
    END IF;
END//

CREATE PROCEDURE sp_publicar_nota(
    IN p_id_docente INT UNSIGNED,
    IN p_id_nota_trimestral BIGINT UNSIGNED
)
main: BEGIN
    DECLARE v_id_asignacion INT UNSIGNED;
    DECLARE v_id_trimestre INT UNSIGNED;
    DECLARE v_id_matricula INT UNSIGNED;
    DECLARE v_id_curso INT UNSIGNED;
    DECLARE v_id_gestion_curso INT UNSIGNED;
    DECLARE v_id_gestion_trimestre INT UNSIGNED;
    DECLARE v_estado_trimestre VARCHAR(20);
    DECLARE v_estado_nota VARCHAR(20);
    DECLARE v_nota_final DECIMAL(5,2);
    DECLARE v_total_criterios INT DEFAULT 0;
    DECLARE v_existe INT DEFAULT 0;
    DECLARE v_cambios INT DEFAULT 0;
    DECLARE v_transaccion_propia BOOLEAN DEFAULT FALSE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF v_transaccion_propia THEN
            ROLLBACK;
        END IF;
        RESIGNAL;
    END;

    IF @@in_transaction = 0 THEN
        START TRANSACTION;
        SET v_transaccion_propia = TRUE;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM notas_trimestrales nt
    JOIN asignacion_materias a ON a.id_asignacion = nt.id_asignacion
    WHERE nt.id_nota_trimestral = p_id_nota_trimestral
      AND a.id_docente = p_id_docente;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:NOTA_NOT_FOUND';
    END IF;

    SELECT nt.id_asignacion, nt.id_trimestre, nt.id_matricula
    INTO v_id_asignacion, v_id_trimestre, v_id_matricula
    FROM notas_trimestrales nt
    WHERE nt.id_nota_trimestral = p_id_nota_trimestral;

    SELECT id_asignacion INTO v_existe
    FROM asignacion_materias
    WHERE id_asignacion = v_id_asignacion AND id_docente = p_id_docente
    FOR UPDATE;
    SELECT id_curso_paralelo INTO v_id_curso
    FROM asignacion_materias
    WHERE id_asignacion = v_id_asignacion;

    SELECT id_gestion INTO v_id_gestion_curso
    FROM cursos_paralelos
    WHERE id_curso_paralelo = v_id_curso
    FOR UPDATE;
    SELECT id_gestion, estado INTO v_id_gestion_trimestre, v_estado_trimestre
    FROM trimestres
    WHERE id_trimestre = v_id_trimestre
    FOR UPDATE;
    IF v_estado_trimestre <> 'ABIERTO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:TRIMESTRE_CERRADO';
    END IF;
    IF v_id_gestion_curso <> v_id_gestion_trimestre THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_ASIGNACION_INVALIDO';
    END IF;
    SELECT estado, nota_final_trimestre
    INTO v_estado_nota, v_nota_final
    FROM notas_trimestrales
    WHERE id_nota_trimestral = p_id_nota_trimestral
      AND id_asignacion = v_id_asignacion
      AND id_trimestre = v_id_trimestre
    FOR UPDATE;
    IF NOT EXISTS (
        SELECT 1 FROM matriculas
        WHERE id_matricula = v_id_matricula AND id_curso_paralelo = v_id_curso
    ) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_ASIGNACION_INVALIDA';
    END IF;

    IF v_estado_nota = 'PUBLICADA' THEN
        IF v_transaccion_propia THEN
            COMMIT;
        END IF;
        SELECT 0 AS changed;
        LEAVE main;
    END IF;

    SELECT COUNT(*) INTO v_total_criterios
    FROM criterios_evaluacion
    WHERE id_asignacion = v_id_asignacion AND id_trimestre = v_id_trimestre;
    IF v_total_criterios > 0 THEN
        SELECT ROUND(
            LEAST(100, GREATEST(0, COALESCE(SUM(
                COALESCE(dn.nota_obtenida / NULLIF(ce.puntaje_maximo, 0) * ce.ponderacion, 0)
            ), 0))),
            2
        )
        INTO v_nota_final
        FROM criterios_evaluacion ce
        LEFT JOIN detalle_notas dn
            ON dn.id_criterio = ce.id_criterio AND dn.id_matricula = v_id_matricula
        WHERE ce.id_asignacion = v_id_asignacion AND ce.id_trimestre = v_id_trimestre;
    END IF;

    UPDATE notas_trimestrales
    SET nota_final_trimestre = v_nota_final,
        estado = 'PUBLICADA',
        fecha_cierre = NOW()
    WHERE id_nota_trimestral = p_id_nota_trimestral AND estado = 'BORRADOR';

    SET v_cambios = ROW_COUNT();
    IF v_transaccion_propia THEN
        COMMIT;
    END IF;
    SELECT v_cambios AS changed;
END//

DELIMITER ;
