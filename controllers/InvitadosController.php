<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ProduccionModel.php';
require_once __DIR__ . '/../app/services/ProduccionService.php';

class InvitadosController extends BaseController {
    private ProduccionService $produccionService;
    private ProduccionModel $produccionModel;

    public function __construct() {
        $this->startSession();

        // Validar login
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }

        // Validar rol permitido
        $this->requireRole(['invitado']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');

        // Crear el modelo y pasarlo al servicio
        $this->produccionModel = new ProduccionModel();
        $this->produccionService = new ProduccionService($this->produccionModel);
    }

    public function index(): void {
        date_default_timezone_set('America/Asuncion');
        $fechaSeleccionada = $_GET['fecha'] ?? ($_POST['fecha'] ?? date('Y-m-d'));

        $produccionesResumen = $this->produccionService->getProduccionPorFecha($fechaSeleccionada);
        $resumenPorGrupo = $this->produccionService->getResumenPorGrupo($produccionesResumen);

        $data = [
            'view' => 'invitados/index',
            'produccionesResumen' => $produccionesResumen,
            'resumenPorGrupo' => $resumenPorGrupo,
            'fechaSeleccionada' => $fechaSeleccionada,
            'ultimoIdInicial' => $this->produccionModel->getMaxIdByFecha($fechaSeleccionada)
        ];

        $this->renderLayout($data['view'], $data);
    }

    private function renderLayout(string $view, array $data): void {
        $data['view'] = $view;
        extract($data);
        require __DIR__ . '/../views/layouts/main.php';
    }

    public function stream(): void
    {
        require_once __DIR__ . '/../helpers/SseStreamHelper.php';

        $fecha = $_GET['fecha'] ?? date('Y-m-d');
        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int) $_SERVER['HTTP_LAST_EVENT_ID']
            : (int) ($_GET['ultimo_id'] ?? 0);

        $model = new ProduccionModel();
        SseStreamHelper::iniciarCabeceras();
        SseStreamHelper::ejecutarBucle(
            $ultimoId,
            'nueva_produccion',
            function ($idActual) use ($model, $fecha) {
                return $model->getNuevasProduccionesSSE($idActual, $fecha, null, null);
            },
            25,
            function () use ($model, $fecha) {
                return $model->getHuellaEstadoDia($fecha, null, null);
            }
        );
        exit;
    }

}
