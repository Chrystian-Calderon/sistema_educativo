USE colegio_db;

SET @auditor_usuario = 'seed';

INSERT INTO usuarios (ci, nombres, correo, password_hash, rol, id_docente, estado)
VALUES (
    'admin',
    'Administrador del Sistema',
    'user@example.com',
    '$2y$10$zctxdSQILLs4iVQYL2W.m.hmP84HlnIrINNo9GupeJuAWpF4EWEl.',
    'ADMIN',
    NULL,
    'ACTIVO'
)
ON DUPLICATE KEY UPDATE
    nombres = VALUES(nombres),
    correo = VALUES(correo),
    password_hash = VALUES(password_hash),
    rol = VALUES(rol),
    id_docente = NULL,
    estado = 'ACTIVO';
