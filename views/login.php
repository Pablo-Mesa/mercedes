<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión · SOLVER-APP</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/public/images/icono_solver_nobg.png">
    <link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/style.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/css_cubo.css">
    <script>window.APP_BASE_PATH = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script src="<?= BASE_PATH ?>/public/js/tool-kit-v002.js"></script>
</head>
<body class="login-body">

    <div class="login-wrapper">        
        <div class="login-card">
            <div class="login-brand">
                <!-- <img src="<?= BASE_PATH ?>/public/images/icono_solver_nobg.png" alt="Logo" class="login-logo"> -->
                <div id="contenedorCuboLogin"></div>
                <h1>SOLVER-APP</h1>
                <p>Ingresa con tus credenciales para continuar</p>
            </div>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <form action="<?= BASE_PATH ?>/login" method="POST" class="login-form" id="loginForm">
                <?= CsrfProtection::field() ?>
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" placeholder="admin@correo.com" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>

                <div class="form-group" style="text-align: right; margin-top: -6px; margin-bottom: 16px;">
                    <a href="<?= BASE_PATH ?>/recuperar-password" style="font-size: 0.9rem; text-decoration: none;">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
            </form>
            
            <!--         
            <div class="login-hint">
                <strong>Credenciales por defecto</strong>
                <span>admin@correo.com &nbsp;/&nbsp; admin123</span>
            </div>
            -->
        </div>
    </div>

    <script src="<?= BASE_PATH ?>/public/js/main.js"></script>
    <script src="<?= BASE_PATH ?>/public/js/loader.js"></script>

    <script>
        // Dibujar cubo en el login
        drawCube("contenedorCuboLogin", false, "28px");
    </script>
</body>
</html>