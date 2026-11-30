<?php
/**
 * controllers/DashboardController.php
 * Controla el panel principal tras iniciar sesión.
 */
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/DashboardModel.php';
require_once __DIR__ . '/BaseController.php';

class DashboardController extends BaseController
{
    public function __construct()
    {
        $this->startSession();
        $this->requireRole(['admin']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');
    }

    /**
     * Valida sesión activa y renderiza el dashboard dentro del Layout Maestro.
     */
    public function index(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }

        $userModel = new User();
        $totalUsuarios = count($userModel->getAll());
        $usuarioActual = $userModel->findById((int)$_SESSION['user_id']);

        $produccionModel = new ProduccionModel();
        $dashboardModel = new DashboardModel();

        // Crear objeto fecha en la zona horaria de Asunción
        $fechaParaguay = new DateTime('now', new DateTimeZone('America/Asuncion'));

        // Extraer año y mes desde esa fecha
        $anio = $fechaParaguay->format('Y');
        $mesSeleccionado = $_GET['mes'] ?? $fechaParaguay->format('n'); // mes actual por defecto

        $grupoSeleccionado = $_GET['grupo_id'] ?? null;
        if ($grupoSeleccionado === '') {
            $grupoSeleccionado = null;
        }

        $produccionesPorDia = $produccionModel->getProduccionPorDia((int)$mesSeleccionado, (int)$anio, $grupoSeleccionado);
        $resumenMensual     = $produccionModel->getProduccionResumenMensual((int)$mesSeleccionado, (int)$anio, $grupoSeleccionado);
        $totales            = $produccionModel->getTotalesPorMes((int)$mesSeleccionado, (int)$anio, $grupoSeleccionado);
        $puntoDeControl     = $dashboardModel->getNombrePuntoDeControl();

        $gruposModel = new GruposModel();
        $grupos = $gruposModel->getAll();

        $settingsModel = new SettingsModel();
        $toolAsistenciasEnabled = (int)$settingsModel->getValue('tool_asistencias_enabled') === 1;

        // En index(), antes de cargar views/dashboard.php:
        $mesNum = (int) $mesSeleccionado;
        $anioActual = (int) $anio;
        $grupoIdFiltro = !empty($grupoSeleccionado) ? (int) $grupoSeleccionado : null;
        $ultimoIdMes = $produccionModel->getMaxIdByMes($mesNum, $anioActual, $grupoIdFiltro);

        $view = 'dashboard';
        require __DIR__ . '/../views/layouts/main.php';
    }

    public function stream(): void
    {
        require_once __DIR__ . '/../helpers/SseStreamHelper.php';

        $fechaParaguay = new DateTime('now', new DateTimeZone('America/Asuncion'));
        $mes = (int) ($_GET['mes'] ?? $fechaParaguay->format('n'));
        $anio = (int) $fechaParaguay->format('Y');
        $grupoId = !empty($_GET['grupo_id']) ? (int) $_GET['grupo_id'] : null;
        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int) $_SERVER['HTTP_LAST_EVENT_ID']
            : (int) ($_GET['ultimo_id'] ?? 0);

        $produccionModel = new ProduccionModel();

        SseStreamHelper::iniciarCabeceras();
        SseStreamHelper::ejecutarBucle($ultimoId, 'actualizar_dashboard', function ($idActual) use ($produccionModel, $mes, $anio, $grupoId) {
            $maxActual = $produccionModel->getMaxIdByMes($mes, $anio, $grupoId);
            if ($maxActual <= $idActual) {
                return [];
            }
            return [['id' => $maxActual]];
        });
        exit;
    }

}
