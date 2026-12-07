<?php
/**
 * views/auth/recuperar-password.php
 * Formulario público para solicitar enlace de recuperación de contraseña.
 */
?>
<link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/style.css">
<link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/css_cubo.css">
<script src="<?= BASE_PATH ?>/public/js/tool-kit-v002.js"></script>

<div class="w-full align-start">
    <div id="contenedorCuboLogin"></div>
</div>

<div class="page-header page-header-actions">        
    <div>
        <h2>Recuperar contraseña</h2>
        <p>Ingresa tu correo electrónico registrado y te enviaremos un enlace para restablecer tu clave.</p>
    </div>
</div>

<div class="panel form-panel" tabindex="0" role="region" aria-label="Formulario de recuperación de contraseña">
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_PATH ?>/recuperar-password">
        <?= CsrfProtection::field() ?>

        <div class="form-group">
            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" required autofocus
                   class="form-control" placeholder="tu-correo@ejemplo.com">
        </div>

        <div class="form-actions" style="display: flex; gap: 10px; align-items: center;">
            <button type="submit" class="btn btn-primary">Enviar enlace</button>
            <a href="<?= BASE_PATH ?>/login" class="btn btn-secondary">Volver al inicio de sesión</a>
        </div>
    </form>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            drawCube("contenedorCuboLogin", false, "28px");
        });
    </script>
</div>
