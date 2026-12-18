USE colegio_db;

DROP PROCEDURE IF EXISTS sp_registrar_matricula;
DROP PROCEDURE IF EXISTS sp_actualizar_matricula;

DELIMITER //

CREATE PROCEDURE sp_registrar_matricula(
    IN p_id_estudiante INT UNSIGNED,
    IN p_id_curso_paralelo INT UNSIGNED,
    IN p_tipo_ingreso VARCHAR(20),
    IN p_fecha_matricula DATE,
    IN p_estado_matricula VARCHAR(20),
    IN p_observaciones TEXT
)
BEGIN
    DECLARE v_estado_estudiante VARCHAR(20);
    DECLARE v_estado_gestion VARCHAR(20);
    DECLARE v_cupo INT;
    DECLARE v_matriculados INT;
    DECLARE v_existe INT DEFAULT 0;
    DECLARE v_id_matricula INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_tipo_ingreso NOT IN ('NUEVO', 'ANTIGUO', 'TRASLADO')
       OR p_estado_matricula NOT IN ('INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_INVALIDA';
    END IF;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_existe FROM estudiantes WHERE id_estudiante = p_id_estudiante;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:ESTUDIANTE_NOT_FOUND';
    END IF;
    SELECT estado INTO v_estado_estudiante FROM estudiantes WHERE id_estudiante = p_id_estudiante FOR UPDATE;
    IF v_estado_estudiante <> 'ACTIVO' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:ESTUDIANTE_INACTIVO';
    END IF;

    SELECT COUNT(*) INTO v_existe FROM cursos_paralelos WHERE id_curso_paralelo = p_id_curso_paralelo;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CURSO_NOT_FOUND';
    END IF;
    SELECT COALESCE(cp.cupo_maximo, 0), ge.estado
    INTO v_cupo, v_estado_gestion
    FROM cursos_paralelos cp
    JOIN gestiones ge ON ge.id_gestion = cp.id_gestion
    WHERE cp.id_curso_paralelo = p_id_curso_paralelo
    FOR UPDATE;

    IF v_estado_gestion <> 'ACTIVA' THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_NOT_ACTIVE';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM matriculas
    WHERE id_estudiante = p_id_estudiante AND id_curso_paralelo = p_id_curso_paralelo;
    IF v_existe > 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_DUPLICADA';
    END IF;

    SELECT COUNT(*) INTO v_matriculados
    FROM matriculas
    WHERE id_curso_paralelo = p_id_curso_paralelo;
    IF v_matriculados >= v_cupo THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CUPO_COMPLETO';
    END IF;

    INSERT INTO matriculas
        (id_estudiante, id_curso_paralelo, tipo_ingreso, fecha_matricula, estado_matricula, observaciones)
    VALUES
        (p_id_estudiante, p_id_curso_paralelo, p_tipo_ingreso, p_fecha_matricula, p_estado_matricula, p_observaciones);
    SET v_id_matricula = LAST_INSERT_ID();

    COMMIT;
    SELECT v_id_matricula AS id_matricula;
END//

CREATE PROCEDURE sp_actualizar_matricula(
    IN p_id_matricula INT UNSIGNED,
    IN p_id_curso_paralelo INT UNSIGNED,
    IN p_tipo_ingreso VARCHAR(20),
    IN p_fecha_matricula DATE,
    IN p_estado_matricula VARCHAR(20),
    IN p_observaciones TEXT
)
BEGIN
    DECLARE v_id_estudiante INT UNSIGNED;
    DECLARE v_id_curso_actual INT UNSIGNED;
    DECLARE v_estado_gestion VARCHAR(20);
    DECLARE v_cupo INT;
    DECLARE v_matriculados INT;
    DECLARE v_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_tipo_ingreso NOT IN ('NUEVO', 'ANTIGUO', 'TRASLADO')
       OR p_estado_matricula NOT IN ('INSCRITO', 'APROBADO', 'REPROBADO', 'ABANDONO') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_INVALIDA';
    END IF;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_existe FROM matriculas WHERE id_matricula = p_id_matricula;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:MATRICULA_NOT_FOUND';
    END IF;
    SELECT id_estudiante, id_curso_paralelo
    INTO v_id_estudiante, v_id_curso_actual
    FROM matriculas
    WHERE id_matricula = p_id_matricula
    FOR UPDATE;

    IF p_id_curso_paralelo <> v_id_curso_actual THEN
        SELECT COUNT(*) INTO v_existe FROM cursos_paralelos WHERE id_curso_paralelo = p_id_curso_paralelo;
        IF v_existe = 0 THEN
            SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CURSO_NOT_FOUND';
        END IF;

        SELECT COALESCE(cp.cupo_maximo, 0), ge.estado
        INTO v_cupo, v_estado_gestion
        FROM cursos_paralelos cp
        JOIN gestiones ge ON ge.id_gestion = cp.id_gestion
        WHERE cp.id_curso_paralelo = p_id_curso_paralelo
        FOR UPDATE;

        IF v_estado_gestion <> 'ACTIVA' THEN
            SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_NOT_ACTIVE';
        END IF;

        SELECT COUNT(*) INTO v_existe
        FROM matriculas
        WHERE id_estudiante = v_id_estudiante
          AND id_curso_paralelo = p_id_curso_paralelo
          AND id_matricula <> p_id_matricula;
        IF v_existe > 0 THEN
            SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:MATRICULA_DUPLICADA';
        END IF;

        SELECT COUNT(*) INTO v_matriculados
        FROM matriculas
        WHERE id_curso_paralelo = p_id_curso_paralelo;
        IF v_matriculados >= v_cupo THEN
            SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:CUPO_COMPLETO';
        END IF;
    END IF;

    UPDATE matriculas
    SET id_curso_paralelo = p_id_curso_paralelo,
        tipo_ingreso = p_tipo_ingreso,
        fecha_matricula = p_fecha_matricula,
        estado_matricula = p_estado_matricula,
        observaciones = p_observaciones
    WHERE id_matricula = p_id_matricula;

    COMMIT;
END//

DELIMITER ;
