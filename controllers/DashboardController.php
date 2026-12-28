<?php
/**
 * controllers/DashboardController.php
 * Controla el panel principal (Resumen Mensual) tras iniciar sesión.
 */
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/DashboardModel.php';
require_once __DIR__ . '/../models/ProduccionModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../models/PuntoControlModel.php';
require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../app/services/ContextoService.php';
require_once __DIR__ . '/BaseController.php';

class DashboardController extends BaseController
{
    public function __construct()
    {
        $this->startSession();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }
        $this->requireRole(['admin']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');
    }

    /**
     * Renderiza el Resumen Mensual sincronizado con Ejercicio (Año) y Punto de Control activos.
     */
    public function index(): void
    {
        $userModel     = new User();
        $totalUsuarios = count($userModel->getAll());
        $usuarioActual = $userModel->findById((int) $_SESSION['user_id']);

        $produccionModel   = new ProduccionModel();
        $puntoControlModel = new PuntoControlModel();
        $gruposModel       = new GruposModel();
        $settingsModel     = new SettingsModel();

        $fechaParaguay = new DateTimeImmutable('now', new DateTimeZone('America/Asuncion'));
        $anioReal      = (int) $fechaParaguay->format('Y');
        $mesReal       = (int) $fechaParaguay->format('n');

        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        // Rango de meses habilitados según el Ejercicio (Año) seleccionado
        $mesMaximo = ($anioActivo === $anioReal) ? $mesReal : 12;
        $mesPorDefecto = ($anioActivo === $anioReal) ? $mesReal : 12;

        $mesSeleccionado = isset($_GET['mes']) && $_GET['mes'] !== ''
            ? (int) $_GET['mes']
            : $mesPorDefecto;

        if ($mesSeleccionado < 1) {
            $mesSeleccionado = 1;
        } elseif ($mesSeleccionado > $mesMaximo) {
            $mesSeleccionado = $mesMaximo;
        }

        // Empresas pertenecientes al Punto de Control activo
        $grupos = $this->obtenerGruposDePuntoControl($gruposModel, $puntoControlId);
        $idsGruposValidos = array_map(static fn(array $g): int => (int) $g['id_grupo'], $grupos);

        $grupoIdFiltro = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== ''
            ? (int) $_GET['grupo_id']
            : null;

        // Si el grupo recibido por URL no pertenece al Punto de Control activo, limpiar filtro
        if ($grupoIdFiltro !== null && !in_array($grupoIdFiltro, $idsGruposValidos, true)) {
            $grupoIdFiltro = null;
        }

        $grupoSeleccionado = $grupoIdFiltro;

        $produccionesPorDia = $produccionModel->getProduccionPorDia(
            $mesSeleccionado,
            $anioActivo,
            $grupoIdFiltro,
            $puntoControlId
        );
        $resumenMensual = $produccionModel->getProduccionResumenMensual(
            $mesSeleccionado,
            $anioActivo,
            $grupoIdFiltro,
            $puntoControlId
        );
        $totales = $produccionModel->getTotalesPorMes(
            $mesSeleccionado,
            $anioActivo,
            $grupoIdFiltro,
            $puntoControlId
        );

        $puntoDeControl = $puntoControlId > 0
            ? $puntoControlModel->findById($puntoControlId)
            : null;

        $toolAsistenciasEnabled = (int) $settingsModel->getValue('tool_asistencias_enabled') === 1;
        $ultimoIdMes = $produccionModel->getMaxIdByMes(
            $mesSeleccionado,
            $anioActivo,
            $grupoIdFiltro,
            $puntoControlId
        );

        $view = 'dashboard';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Stream SSE en tiempo real acotado al Ejercicio y Punto de Control activos en sesión.
     */
    public function stream(): void
    {
        require_once __DIR__ . '/../helpers/SseStreamHelper.php';

        $fechaParaguay  = new DateTimeImmutable('now', new DateTimeZone('America/Asuncion'));
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        $mes = isset($_GET['mes']) && $_GET['mes'] !== ''
            ? (int) $_GET['mes']
            : (int) $fechaParaguay->format('n');

        $grupoId = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== ''
            ? (int) $_GET['grupo_id']
            : null;

        if ($grupoId !== null) {
            $grupos = $this->obtenerGruposDePuntoControl(new GruposModel(), $puntoControlId);
            $idsValidos = array_map(static fn(array $g): int => (int) $g['id_grupo'], $grupos);
            if (!in_array($grupoId, $idsValidos, true)) {
                $grupoId = null;
            }
        }

        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int) $_SERVER['HTTP_LAST_EVENT_ID']
            : (int) ($_GET['ultimo_id'] ?? 0);

        $produccionModel = new ProduccionModel();

        SseStreamHelper::iniciarCabeceras();
        SseStreamHelper::ejecutarBucle(
            $ultimoId,
            'actualizar_dashboard',
            function ($idActual) use ($produccionModel, $mes, $anioActivo, $grupoId, $puntoControlId) {
                $maxActual = $produccionModel->getMaxIdByMes($mes, $anioActivo, $grupoId, $puntoControlId);
                if ($maxActual <= $idActual) {
                    return [];
                }
                return [['id' => $maxActual]];
            }
        );
        exit;
    }

    /**
     * Devuelve los grupos asociados al Punto de Control activo usando método dedicado o respaldo seguro.
     */
    private function obtenerGruposDePuntoControl(GruposModel $gruposModel, int $puntoControlId): array
    {
        if ($puntoControlId <= 0) {
            return [];
        }

        if (method_exists($gruposModel, 'getByPuntoControl')) {
            return $gruposModel->getByPuntoControl($puntoControlId);
        }

        $todos = $gruposModel->getAll();
        return array_values(array_filter(
            $todos,
            static fn(array $g): bool => (int) ($g['id_punto_control'] ?? 0) === $puntoControlId
        ));
    }
}
