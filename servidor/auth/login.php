<?php
declare(strict_types=1);
require_once appPath('servidor/config/database.php');
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

$esFormulario = str_starts_with(
    $_SERVER['CONTENT_TYPE'] ?? '',
    'application/x-www-form-urlencoded'
);

try {
    $datos = $esFormulario
        ? $_POST
        : json_decode(file_get_contents('php://input'), true);
    $datos = is_array($datos) ? $datos : [];

    $email = trim($datos['txtemail'] ?? $datos['ci'] ?? '');
    $password = $datos['txtpassword'] ?? $datos['password'] ?? '';

    if ($email === '' || $password === '') {
        if ($esFormulario) {
            $_SESSION['errors'] = array_filter([
                'txtemail' => $email === '' ? 'Ingrese su correo.' : null,
                'txtpassword' => $password === '' ? 'Ingrese su contraseña.' : null,
            ]);
            $_SESSION['old'] = ['txtemail' => $email];
            header('Location: ' . url('/login'));
            exit();
        }

        respuestaJson(false, 'Ingrese su correo y contraseña.', null, 422);
    }

    $sesion = login($email, $password);

    if ($sesion === null) {
        if ($esFormulario) {
            $_SESSION['errors'] = [
                'general' => 'Correo o contraseña incorrectos, o la cuenta está inactiva.',
            ];
            $_SESSION['old'] = ['txtemail' => $email];
            header('Location: ' . url('/login'));
            exit();
        }

        respuestaJson(false, 'Credenciales incorrectas o usuario inactivo.', null, 401);
    }

    if ($esFormulario) {
        header('Location: ' . url(destinoPorRol($sesion['rol'])));
        exit();
    }

    respuestaJson(true, 'Bienvenido(a), ' . $sesion['nombres'] . '.', [
        'redirect' => url(destinoPorRol($sesion['rol'])),
        'rol' => $sesion['rol'],
    ]);
} catch (Throwable $e) {
    error_log('Error en login: ' . $e->getMessage());

    if ($esFormulario) {
        $_SESSION['errors'] = [
            'general' => 'Error al iniciar sesión. Intente nuevamente.',
        ];
        $_SESSION['old'] = ['txtemail' => $email ?? ''];
        header('Location: ' . url('/login'));
        exit();
    }

    respuestaJson(false, 'Error al iniciar sesión. Intente nuevamente.', null, 500);
}
