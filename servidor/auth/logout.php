<?php
declare(strict_types=1);
require_once appPath('servidor/helpers/respuesta.php');
require_once appPath('servidor/helpers/auth.php');

logout();

respuestaJson(true, 'Sesión cerrada correctamente.', [
    'redirect' => url('/login'),
]);
