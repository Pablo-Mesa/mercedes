<?php
/**
 * views/auth/restablecer-password.php
 * Formulario público para definir la nueva contraseña mediante token válido.
 * Variables disponibles:
 * - $usuario (array con datos del usuario)
 * - $tokenOriginal (string con el token de recuperación)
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
        <h2>Restablecer contraseña</h2>
        <p>Define tu nueva contraseña (mínimo 12 caracteres). Al guardar, se cerrarán las sesiones activas en la app móvil.</p>
    </div>
</div>

<div class="panel form-panel" tabindex="0" role="region" aria-label="Formulario para nueva contraseña">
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

    <form method="POST" action="<?= BASE_PATH ?>/restablecer-password/store">
        <?= CsrfProtection::field() ?>

        <div class="form-group">
            <label>Nombre</label>
            <input type="text" value="<?= htmlspecialchars($usuario['name'] ?? ''); ?>" disabled class="form-control">
        </div>

        <div class="form-group">
            <label>Correo electrónico</label>
            <input type="text" value="<?= htmlspecialchars($usuario['email'] ?? ''); ?>" disabled class="form-control">
        </div>

        <div class="form-group">
            <label for="password">Nueva contraseña</label>
            <input type="password" id="password" name="password" required class="form-control"
                   minlength="12" autocomplete="new-password"
                   placeholder="Mínimo 12 caracteres">
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirmar nueva contraseña</label>
            <input type="password" id="password_confirm" name="password_confirm" required class="form-control"
                   minlength="12" autocomplete="new-password"
                   placeholder="Repite la nueva contraseña">
        </div>

        <input type="hidden" name="token" value="<?= htmlspecialchars($tokenOriginal ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Guardar nueva contraseña</button>
        </div>
    </form>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            drawCube("contenedorCuboLogin", false, "28px");
        });
    </script>
</div>
