<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/auditoria.php');

/**
 * Auth helpers for colegio_db (roles: ADMIN, SECRETARIA, DOCENTE).
 * Session key: $_SESSION['colegio'] = [id_usuario, nombres, correo, rol, id_docente]
 */

function sesion(): ?array
{
    $s = $_SESSION['colegio'] ?? null;
    return is_array($s) ? $s : null;
}

function rolColegio(): string
{
    return sesion()['rol'] ?? '';
}

/**
 * Require an active colegio session with one of the given roles.
 * Redirects to /login-colegio for pages; exits with 401 JSON for APIs.
 */
function requiereRol(array $roles, bool $esApi = false): void
{
    $sesion = sesion();

    if ($sesion === null || !in_array($sesion['rol'], $roles, true)) {
        if ($esApi) {
            respuestaJson(false, 'Debe iniciar sesión para continuar.', null, 401);
        }
        header('Location: ' . url('/login-colegio'));
        exit();
    }
}

function login(string $ci, string $password): ?array
{
    $conexion = conectar();

    try {
        $stmt = $conexion->prepare(
            "SELECT id_usuario, ci, nombres, correo, password_hash, rol, id_docente
             FROM usuarios
             WHERE (ci = ? OR correo = ?) AND estado = 'ACTIVO'
             LIMIT 1"
        );
        $stmt->bind_param('ss', $ci, $ci);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } finally {
        $conexion->close();
    }

    if ($usuario === null || !password_verify($password, $usuario['password_hash'])) {
        return null;
    }

    $sesion = [
        'id_usuario' => (int) $usuario['id_usuario'],
        'ci'         => $usuario['ci'],
        'nombres'    => $usuario['nombres'],
        'correo'     => $usuario['correo'],
        'rol'        => $usuario['rol'],
        'id_docente' => $usuario['id_docente'] !== null ? (int) $usuario['id_docente'] : null,
    ];

    $_SESSION['colegio'] = $sesion;

    // Registro de último acceso (best-effort)
    try {
        $conexion = conectar();
        $id = $sesion['id_usuario'];
        ejecutarMutacionAuditada($conexion, 'usuarios', 'UPDATE', $id, function () use ($conexion, $id): bool {
            $stmt = $conexion->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            return true;
        });
        $conexion->close();
    } catch (Throwable $e) {
        error_log('No se pudo actualizar ultimo_acceso: ' . $e->getMessage());
    }

    return $sesion;
}

function logout(): void
{
    unset($_SESSION['colegio']);
}

/**
 * Ruta de inicio según el rol tras iniciar sesión.
 */
function destinoPorRol(string $rol): string
{
    return $rol === 'DOCENTE' ? '/docente' : '/dashboard';
}
