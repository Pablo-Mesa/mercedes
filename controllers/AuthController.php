<?php
/**
 * controllers/AuthController.php
 * Controla el inicio y cierre de sesión del sistema.
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ApiLoginIntento.php';
require_once __DIR__ . '/../app/services/MailerService.php';
require_once __DIR__ . '/BaseController.php';

class AuthController extends BaseController
{
    private User $userModel;

    public function __construct()
    {
        $this->startSession();
        $this->userModel = new User();
    }

    public function showLogin(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect($this->getDefaultPath($_SESSION['user_role'] ?? ''));
        }

        require __DIR__ . '/../views/login.php';
    }

    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $_SESSION['error'] = 'Debes completar el correo y la contraseña.';
            $this->redirect(BASE_PATH . '/login');
        }

        $ipCliente = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!filter_var($ipCliente, FILTER_VALIDATE_IP)) {
            $_SESSION['error'] = 'No se pudo identificar la conexión.';
            $this->redirect(BASE_PATH . '/login');
        }

        $controlIntentos = new ApiLoginIntento();
        if ($controlIntentos->estaBloqueado($email, $ipCliente)) {
            $_SESSION['error'] = 'Demasiados intentos. Inténtalo nuevamente más tarde.';
            $this->redirect(BASE_PATH . '/login');
        }

        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            $controlIntentos->registrarFallo($email, $ipCliente);
            $_SESSION['error'] = 'Credenciales incorrectas. Verifica tu correo y contraseña.';
            $this->redirect(BASE_PATH . '/login');
        }

        // Validar estado activo
        if ((int)$user['is_active'] !== 1) {
            $_SESSION['error'] = 'Tu cuenta se encuentra desactivada. Contacta al administrador.';
            $this->redirect(BASE_PATH . '/login');
        }

        // Validar activación SOLO para Riders
        if ($user['role_slug'] === 'rider' && empty($user['activated_at'])) {
            $_SESSION['error'] = 'Tu cuenta aún no ha sido activada. Revisa tu correo para el enlace de activación.';
            $this->redirect(BASE_PATH . '/login');
        }

        // Regenerar sesión
        session_regenerate_id(true);
        CsrfProtection::rotate();

        // Sesión básica
        $_SESSION['user_id']        = (int) $user['id'];
        $_SESSION['user_name']      = $user['name'];
        $_SESSION['user_email']     = $user['email'];
        $_SESSION['user_role']      = $user['role_slug'];
        $_SESSION['user_role_name'] = $user['role_name'];
        $_SESSION['grupo_id']       = $user['grupo_id'] ?? null;

        // Rider: guardar ficha
        if ($_SESSION['user_role'] === 'rider') {
            $rider = $this->userModel->findRiderByUsuario($_SESSION['user_id']);
            if ($rider) {
                $_SESSION['rider_id']   = (int) $rider['id'];
                $_SESSION['rider_name'] = $rider['name'];
            }
        }

        unset($_SESSION['error']);

        // Fecha: GET > POST > actual
        $fecha = $_GET['fecha'] ?? ($_POST['fecha'] ?? date('Y-m-d'));

        $this->redirect($this->getDefaultPath($_SESSION['user_role'], $fecha));
    }

    private function getDefaultPath(string $role, ?string $fecha = null): string
    {
        $settings = new SettingsModel();
        $cuadernoActivo = $settings->getBoolean('tool_cuaderno_enabled');
        $asistenciasActivas = $settings->getBoolean('tool_asistencias_enabled');
        $fechaQuery = urlencode($fecha ?? date('Y-m-d'));

        if ($cuadernoActivo) {
            return match ($role) {
                'admin' => BASE_PATH . '/dashboard',
                'operaciones' => BASE_PATH . '/produccion?vista=tarjetas&fecha=' . $fechaQuery,
                'rider' => BASE_PATH . '/rider_produccion?fecha=' . $fechaQuery,
                'invitado' => BASE_PATH . '/invitados?fecha=' . $fechaQuery,
                default => BASE_PATH . '/login',
            };
        }

        if ($asistenciasActivas) {
            return match ($role) {
                'admin', 'operaciones' => BASE_PATH . '/asistencias',
                'rider' => BASE_PATH . '/rider_asistencia?fecha=' . $fechaQuery,
                'invitado' => BASE_PATH . '/invitados?fecha=' . $fechaQuery,
                default => BASE_PATH . '/login',
            };
        }

        return match ($role) {
            'admin' => BASE_PATH . '/herramientas',
            'operaciones' => BASE_PATH . '/produccion?fecha=' . $fechaQuery,
            'rider' => BASE_PATH . '/rider_produccion?fecha=' . $fechaQuery,
            'invitado' => BASE_PATH . '/invitados?fecha=' . $fechaQuery,
            default => BASE_PATH . '/login',
        };
    }

    public function logout(): void
    {
        $this->startSession();

        $_SESSION = [];
        session_destroy();

        $this->redirect(BASE_PATH . '/login');
    }

    public function showActivateRider(): void
    {
        $token = $_GET['token'] ?? '';
        if ($token === '') {
            $_SESSION['error'] = 'Token de activación inválido.';
            $this->redirect(BASE_PATH . '/login');
        }

        // Buscar usuario por token hash
        $tokenHash = hash('sha256', $token);
        $stmt = Database::getConnection()->prepare("
            SELECT * FROM usuarios 
            WHERE activation_token_hash = :hash 
            AND activation_expires_at > NOW()
            AND role_id = 3
            LIMIT 1
        ");
        $stmt->execute([':hash' => $tokenHash]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $_SESSION['error'] = 'El enlace de activación no es válido o ha expirado.';
            $this->redirect(BASE_PATH . '/login');
        }

        $tokenOriginal = $token;
        $view = 'auth/activar-rider';
        require __DIR__ . '/../views/layouts/public.php';
    }

    public function storeActivateRider(): void
    {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if ($token === '' || $password === '' || $passwordConfirm === '') {
            $_SESSION['error'] = 'Debes completar todos los campos.';
            $this->redirect(BASE_PATH . '/login');
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['error'] = 'Las contraseñas no coinciden.';
            $this->redirect(BASE_PATH . '/activar-rider?token=' . urlencode($token));
        }

        if (strlen($password) < 12) {
            $_SESSION['error'] = 'La contraseña debe tener al menos 12 caracteres.';
            $this->redirect(BASE_PATH . '/activar-rider?token=' . urlencode($token));
        }

        $tokenHash = hash('sha256', $token);
        $stmt = Database::getConnection()->prepare("
            SELECT id FROM usuarios 
            WHERE activation_token_hash = :hash 
            AND activation_expires_at > NOW()
            AND role_id = 3
            LIMIT 1
        ");
        $stmt->execute([':hash' => $tokenHash]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $_SESSION['error'] = 'El enlace de activación no es válido o ha expirado.';
            $this->redirect(BASE_PATH . '/login');
        }

        // Actualizar usuario con nueva contraseña y marcar activación
        $this->userModel->activateUser((int)$usuario['id'], [
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'activated_at' => date('Y-m-d H:i:s'),
            'activation_token_hash' => null,
            'activation_expires_at' => null,
        ]);

        $_SESSION['success'] = 'Cuenta activada correctamente. Ya puedes iniciar sesión.';
        $this->redirect(BASE_PATH . '/login');
    }

        /**
     * Muestra el formulario público para solicitar recuperación de contraseña (GET /recuperar-password).
     */
    public function showForgotPassword(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect($this->getDefaultPath($_SESSION['user_role'] ?? ''));
        }

        $view = 'auth/recuperar-password';
        require __DIR__ . '/../views/layouts/public.php';
    }

    /**
     * Procesa la solicitud de recuperación y envía el enlace por correo (POST /recuperar-password).
     */
    public function sendResetLink(): void
    {
        $email = trim(strtolower($_POST['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Por favor ingresa un correo electrónico válido.';
            $this->redirect(BASE_PATH . '/recuperar-password');
        }

        $ipCliente = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!filter_var($ipCliente, FILTER_VALIDATE_IP)) {
            $_SESSION['error'] = 'No se pudo validar el origen de la solicitud.';
            $this->redirect(BASE_PATH . '/recuperar-password');
        }

        // Rate limiting reutilizando ApiLoginIntento para prevenir abuso de envío de correos
        $controlIntentos = new ApiLoginIntento();
        if ($controlIntentos->estaBloqueado($email, $ipCliente)) {
            $_SESSION['error'] = 'Demasiadas solicitudes. Por favor intenta nuevamente más tarde.';
            $this->redirect(BASE_PATH . '/recuperar-password');
        }

        // Registrar intento para limitar frecuencia por IP/Email
        $controlIntentos->registrarFallo($email, $ipCliente);

        // Mensaje genérico obligatorio para evitar enumeración de usuarios
        $mensajeExitoGenerico = 'Si el correo está registrado en nuestro sistema, recibirás un enlace para restablecer tu contraseña en los próximos minutos.';

        $user = $this->userModel->findByEmail($email);

        // Solo generar y enviar token si el usuario existe y está activo
        if ($user && (int)$user['is_active'] === 1) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 1800); // Expira en 30 minutos

            if ($this->userModel->setPasswordResetToken((int)$user['id'], $tokenHash, $expiresAt)) {
                $urlBase = $this->buildBaseUrl();
                $enlace = $urlBase . BASE_PATH . '/restablecer-password?token=' . urlencode($token);

                $asunto = 'Recuperación de contraseña · SOLVER-APP';
                $cuerpo = "Hola {$user['name']},\n\n"
                        . "Recibimos una solicitud para restablecer la contraseña de tu cuenta en SOLVER-APP.\n\n"
                        . "Haz clic en el siguiente enlace para crear una nueva contraseña (válido por 30 minutos):\n"
                        . "{$enlace}\n\n"
                        . "Por tu seguridad, al cambiar tu contraseña se cerrarán las sesiones activas en la aplicación móvil.\n\n"
                        . "Si no solicitaste este cambio, puedes ignorar este mensaje; tu contraseña actual seguirá funcionando.\n";

                $enviado = MailerService::send($user['email'], $asunto, $cuerpo);
                if (!$enviado) {
                    error_log('[Solver Password Reset] Falló el envío de correo a: ' . $user['email']);
                }
            }
        }

        $_SESSION['success'] = $mensajeExitoGenerico;
        $this->redirect(BASE_PATH . '/recuperar-password');
    }

    /**
     * Muestra el formulario para definir la nueva contraseña (GET /restablecer-password).
     */
    public function showResetPassword(): void
    {
        $token = trim($_GET['token'] ?? '');

        if ($token === '' || strlen($token) !== 64 || !ctype_xdigit($token)) {
            $_SESSION['error'] = 'El enlace de recuperación no es válido.';
            $this->redirect(BASE_PATH . '/login');
        }

        $tokenHash = hash('sha256', $token);
        $usuario = $this->userModel->findByValidResetToken($tokenHash);

        if (!$usuario) {
            $_SESSION['error'] = 'El enlace de recuperación no es válido o ha expirado. Solicita uno nuevo.';
            $this->redirect(BASE_PATH . '/recuperar-password');
        }

        $tokenOriginal = $token;
        $view = 'auth/restablecer-password';
        require __DIR__ . '/../views/layouts/public.php';
    }

    /**
     * Valida y guarda la nueva contraseña, invalida el token y revoca sesiones de la APK (POST /restablecer-password/store).
     */
    public function storeResetPassword(): void
    {
        $token = trim($_POST['token'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if ($token === '' || strlen($token) !== 64 || !ctype_xdigit($token)) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            $this->redirect(BASE_PATH . '/login');
        }

        if ($password === '' || $passwordConfirm === '') {
            $_SESSION['error'] = 'Debes completar ambos campos de contraseña.';
            $this->redirect(BASE_PATH . '/restablecer-password?token=' . urlencode($token));
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['error'] = 'Las contraseñas no coinciden.';
            $this->redirect(BASE_PATH . '/restablecer-password?token=' . urlencode($token));
        }

        if (strlen($password) < 12) {
            $_SESSION['error'] = 'La contraseña debe tener al menos 12 caracteres.';
            $this->redirect(BASE_PATH . '/restablecer-password?token=' . urlencode($token));
        }

        $tokenHash = hash('sha256', $token);
        $usuario = $this->userModel->findByValidResetToken($tokenHash);

        if (!$usuario) {
            $_SESSION['error'] = 'El enlace de recuperación no es válido o ha expirado. Solicita uno nuevo.';
            $this->redirect(BASE_PATH . '/recuperar-password');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $actualizado = $this->userModel->resetPasswordAndRevokeSessions((int)$usuario['id'], $passwordHash);

        if (!$actualizado) {
            $_SESSION['error'] = 'Ocurrió un error al actualizar la contraseña. Inténtalo nuevamente.';
            $this->redirect(BASE_PATH . '/restablecer-password?token=' . urlencode($token));
        }

        session_regenerate_id(true);
        CsrfProtection::rotate();

        $_SESSION['success'] = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión en la Web o en Solver Mobile.';
        $this->redirect(BASE_PATH . '/login');
    }

    /**
     * Construye la URL base absoluta (esquema + host) compatible con proxies/túneles HTTPS y entorno local.
     */
    private function buildBaseUrl(): string
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains((string)$_SERVER['HTTP_CF_VISITOR'], '"https"'))
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;

        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';

        return $scheme . '://' . $host;
    }

}