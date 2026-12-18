USE colegio_db;

DROP PROCEDURE IF EXISTS sp_crear_gestion;
DROP PROCEDURE IF EXISTS sp_actualizar_gestion;
DROP PROCEDURE IF EXISTS sp_actualizar_trimestre;

DELIMITER //

CREATE PROCEDURE sp_crear_gestion(
    IN p_anio SMALLINT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE,
    IN p_estado VARCHAR(20)
)
BEGIN
    DECLARE v_bloqueo INT DEFAULT 0;
    DECLARE v_id_gestion INT UNSIGNED;
    DECLARE v_dias INT;
    DECLARE v_base INT;
    DECLARE v_resto INT;
    DECLARE v_offset INT DEFAULT 0;
    DECLARE v_largo INT;
    DECLARE v_numero INT DEFAULT 1;
    DECLARE v_inicio DATE;
    DECLARE v_fin DATE;
    DECLARE v_nombre VARCHAR(40);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF v_bloqueo = 1 THEN
            DO RELEASE_LOCK('colegio_gestion_activa');
        END IF;
        RESIGNAL;
    END;

    IF p_fecha_fin <= p_fecha_inicio OR p_estado NOT IN ('PLANIFICACION', 'ACTIVA', 'CERRADA') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_INVALIDA';
    END IF;

    SELECT GET_LOCK('colegio_gestion_activa', 10) INTO v_bloqueo;
    IF v_bloqueo IS NULL OR v_bloqueo <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:LOCK_TIMEOUT';
    END IF;

    START TRANSACTION;

    IF p_estado = 'ACTIVA' AND EXISTS (SELECT 1 FROM gestiones WHERE estado = 'ACTIVA') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_ACTIVA';
    END IF;

    INSERT INTO gestiones (anio, fecha_inicio, fecha_fin, estado)
    VALUES (p_anio, p_fecha_inicio, p_fecha_fin, p_estado);
    SET v_id_gestion = LAST_INSERT_ID();

    SET v_dias = DATEDIFF(p_fecha_fin, p_fecha_inicio) + 1;
    SET v_base = FLOOR(v_dias / 3);
    SET v_resto = v_dias - (2 * v_base);

    WHILE v_numero <= 3 DO
        SET v_largo = IF(v_numero < 3, v_base, v_resto);
        SET v_inicio = DATE_ADD(p_fecha_inicio, INTERVAL v_offset DAY);
        SET v_fin = DATE_ADD(p_fecha_inicio, INTERVAL (v_offset + v_largo - 1) DAY);
        SET v_nombre = CASE v_numero
            WHEN 1 THEN 'Primer Trimestre'
            WHEN 2 THEN 'Segundo Trimestre'
            ELSE 'Tercer Trimestre'
        END;

        INSERT INTO trimestres (id_gestion, numero, nombre, fecha_inicio, fecha_fin, estado)
        VALUES (v_id_gestion, CAST(v_numero AS CHAR), v_nombre, v_inicio, v_fin, 'ABIERTO');

        SET v_offset = v_offset + v_largo;
        SET v_numero = v_numero + 1;
    END WHILE;

    COMMIT;
    DO RELEASE_LOCK('colegio_gestion_activa');
    SET v_bloqueo = 0;
    SELECT v_id_gestion AS id_gestion;
END//

CREATE PROCEDURE sp_actualizar_gestion(
    IN p_id_gestion INT UNSIGNED,
    IN p_anio SMALLINT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE,
    IN p_estado VARCHAR(20)
)
BEGIN
    DECLARE v_bloqueo INT DEFAULT 0;
    DECLARE v_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF v_bloqueo = 1 THEN
            DO RELEASE_LOCK('colegio_gestion_activa');
        END IF;
        RESIGNAL;
    END;

    IF p_fecha_fin <= p_fecha_inicio OR p_estado NOT IN ('PLANIFICACION', 'ACTIVA', 'CERRADA') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_INVALIDA';
    END IF;

    SELECT GET_LOCK('colegio_gestion_activa', 10) INTO v_bloqueo;
    IF v_bloqueo IS NULL OR v_bloqueo <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:409:LOCK_TIMEOUT';
    END IF;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_existe FROM gestiones WHERE id_gestion = p_id_gestion;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:GESTION_NOT_FOUND';
    END IF;

    IF p_estado = 'ACTIVA'
       AND EXISTS (SELECT 1 FROM gestiones WHERE estado = 'ACTIVA' AND id_gestion <> p_id_gestion) THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:GESTION_ACTIVA';
    END IF;

    UPDATE gestiones
    SET anio = p_anio, fecha_inicio = p_fecha_inicio, fecha_fin = p_fecha_fin, estado = p_estado
    WHERE id_gestion = p_id_gestion;

    COMMIT;
    DO RELEASE_LOCK('colegio_gestion_activa');
    SET v_bloqueo = 0;
END//

CREATE PROCEDURE sp_actualizar_trimestre(
    IN p_id_trimestre INT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE,
    IN p_estado VARCHAR(20)
)
BEGIN
    DECLARE v_existe INT DEFAULT 0;

    IF p_fecha_fin <= p_fecha_inicio OR p_estado NOT IN ('ABIERTO', 'CERRADO') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:422:TRIMESTRE_INVALIDO';
    END IF;

    SELECT COUNT(*) INTO v_existe FROM trimestres WHERE id_trimestre = p_id_trimestre;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 1644, MESSAGE_TEXT = 'APP:404:TRIMESTRE_NOT_FOUND';
    END IF;

    UPDATE trimestres
    SET fecha_inicio = p_fecha_inicio, fecha_fin = p_fecha_fin, estado = p_estado
    WHERE id_trimestre = p_id_trimestre;
END//

DELIMITER ;
