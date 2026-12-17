<?php
$errores = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];

unset($_SESSION['errors'], $_SESSION['old']);

if (isset($_SESSION['notificacion'])) {
    $notificacion = $_SESSION['notificacion'];
    require_once appPath('cliente/components/Notificacion.php');
    mostrarNotificacion($notificacion['mensaje'], $notificacion['tipo']);
    unset($_SESSION['notificacion']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <!--CDn CSS Bootrap-->
    <link rel="stylesheet" href="../css/login.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('cliente/assets/css/notificacion.css') ?>">
</head>
<body>
    <div class="vh-100 d-flex justify-content-center align-items-center ">
        <div class="col-md-5 p-5 shadow-sm border rounded-5 border-primary
        bg-white">
        <!-- Logo -->
            <div class="text-center mb-3">
                <img src="<?= url('cliente/assets/img/logo.jpg') ?>" alt="Logo Sistema Educativo" class="logo-form" width="100">
            </div>
            <h2 class="text-center mb-4 text-primary">SISTEMA EDUCATIVO</h2>

            <!--Formulario de Login de Acceso-->
                <form action="<?= url('/login') ?>" method="POST">
                    <?php if (isset($errores['general'])): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($errores['general']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="txtemail" class="form-label">Correo:</label>
                        <input type="email" id="txtemail" class="form-control border border-primary <?= isset($errores['txtemail']) ? 'is-invalid' : '' ?>" name="txtemail" value="<?= htmlspecialchars($old['txtemail'] ?? '') ?>" aria-describedby="error-email" required>
                        <?php if (isset($errores['txtemail'])): ?>
                            <div id="error-email" class="invalid-feedback">
                                <?= htmlspecialchars($errores['txtemail']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="txtpassword" class="form-label">Contraseña:</label>
                        <input type="password" id="txtpassword" class="form-control border border-primary <?= isset($errores['txtpassword']) ? 'is-invalid' : '' ?>" name="txtpassword" aria-describedby="error-password" required>
                        <?php if (isset($errores['txtpassword'])): ?>
                            <div id="error-password" class="invalid-feedback">
                                <?= htmlspecialchars($errores['txtpassword']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <p class="small"><a class="text-primary" href="<?= url('/recuperar-password') ?>">Has olvidado tu contraseña?</a></p>

                    <div class="d-grid">
                        <button class="btn btn-primary" type="submit">Acceso</button>
                    </div>
                </form>
    <script src="<?= url('cliente/assets/js/notificacion.js') ?>"></script>
    <!--CDN JS Bootrap-->
    <script src="<?= url('cliente/assets/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>