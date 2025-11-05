<?php
/**
 * Página de inicio de sesión
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

// Si ya está autenticado, redirigir al dashboard
if (Auth::check()) {
    redirect(APP_URL . '/public/dashboard.php');
}

$error = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Por favor ingrese email y contraseña';
    } else {
        if (Auth::login($email, $password)) {
            redirect(APP_URL . '/public/dashboard.php');
        } else {
            $error = 'Credenciales incorrectas';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1><?php echo APP_NAME; ?></h1>
                <p>Sistema de Gestión Financiera</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo h($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" required autofocus
                           value="<?php echo h($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Iniciar Sesión
                </button>
            </form>

            <div class="login-footer">
                <p><small>Credenciales por defecto: admin@empresa.com / admin123</small></p>
                <p><small>Versión <?php echo APP_VERSION; ?></small></p>
            </div>
        </div>
    </div>
</body>
</html>
