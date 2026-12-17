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
    <title>Iniciar Sesión | SolverApp</title>
    <link rel="icon" type="image/png" href="<?= BASE_PATH ?>/public/images/icono_solver_nobg.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/login.css?v=1">
</head>
<body class="login-page">

    <main class="login-split">
        <!-- Panel Izquierdo: Identidad de Marca + Cubo 3D -->
        <section class="login-brand-panel" aria-label="Identidad SolverApp">
            <div class="brand-top-tag">
                <span class="brand-dot"></span>
                <span>PLATAFORMA OPERATIVA</span>
            </div>

            <div class="brand-center">
                <div id="contenedorCuboLogin" aria-hidden="true"></div>
                <div>
                    <h1 class="brand-title">SOLVER-APP</h1>
                    <p class="brand-subtitle">
                        Gestión logística, control de asistencias y liquidaciones en tiempo real.
                    </p>
                </div>
            </div>

            <div class="brand-pillars">
                <div class="pillar-item">
                    <span class="pillar-code">01 / LIVE</span>
                    <span class="pillar-label">Control en tiempo real</span>
                </div>
                <div class="pillar-item">
                    <span class="pillar-code">02 / FLOTA</span>
                    <span class="pillar-label">Asistencias y turnos</span>
                </div>
                <div class="pillar-item">
                    <span class="pillar-code">03 / DATA</span>
                    <span class="pillar-label">Liquidación precisa</span>
                </div>
            </div>
        </section>

        <!-- Panel Derecho: Formulario de Acceso -->
        <section class="login-form-panel">
            <div class="login-form-box">
                <header class="form-header">
                    <h2>Bienvenido de nuevo</h2>
                    <p>Ingresa tus credenciales para acceder al panel.</p>
                </header>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-error" role="alert">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success" role="status">
                        <?= htmlspecialchars($_SESSION['success']) ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <form action="<?= BASE_PATH ?>/login" method="POST" id="loginForm">
    
                    <?= CsrfProtection::field() ?>

                    <div class="form-group">
                        <label for="email">Correo electrónico</label>
                        <div class="input-wrapper">
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control"
                                   placeholder="usuario@solver-hub.com"
                                   autocomplete="email"
                                   required
                                   autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="input-wrapper">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control input-password"
                                   placeholder="••••••••"
                                   autocomplete="current-password"
                                   required>
                            <button type="button"
                                    id="togglePassword"
                                    class="btn-toggle-pass"
                                    aria-label="Mostrar u ocultar contraseña"
                                    title="Mostrar contraseña">
                                <svg id="iconEyeOpen" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg id="iconEyeClosed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <a href="<?= BASE_PATH ?>/recuperar-password" class="link-forgot">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>

                    <button type="submit" id="btnLoginSubmit" class="btn-submit">
                        Ingresar al sistema
                    </button>
                </form>

                <footer class="login-footer-note">
                    Solver Hub &copy; <?= date('Y') ?> &bull; Acceso restringido a personal autorizado
                </footer>
            </div>
        </section>
    </main>

    <script src="<?= BASE_PATH ?>/public/js/main.js?v=2"></script>
    <script src="<?= BASE_PATH ?>/public/js/login.js?v=2"></script>
</body>
</html>