<?php
/**
 * Control de asistencias para administración y operaciones.
 */
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/AsistenciaModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../app/repositories/AsistenciasRepository.php';
require_once __DIR__ . '/../app/services/AsistenciaStreamService.php';
require_once __DIR__ . '/../app/services/ContextoService.php';

class AdminAsistenciasController extends BaseController
{
    private AsistenciaModel $asistenciaModel;
    private AsistenciaStreamService $asistenciaStreamService;
    private AsistenciasRepository $asistenciasRepository;
    private GruposModel $gruposModel;

    public function __construct()
    {
        $this->startSession();
        $this->requireRole(['admin', 'operaciones']);
        $this->requireToolEnabled(
            'tool_asistencias_enabled',
            'El Control de Asistencias está desactivado.'
        );

        ContextoService::inicializar();

        $this->asistenciaModel         = new AsistenciaModel();
        $this->gruposModel             = new GruposModel();
        $this->asistenciasRepository   = new AsistenciasRepository();
        $this->asistenciaStreamService = new AsistenciaStreamService($this->asistenciasRepository);
    }

    /**
     * GET → Mostrar asistencias del día (admin/operaciones)
     */
    public function index(): void
    {
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        $fecha = $this->normalizarFechaPorAnio($_GET['fecha'] ?? null, $anioActivo);

        $esOperaciones = ($_SESSION['user_role'] ?? '') === 'operaciones' && !empty($_SESSION['grupo_id']);

        if ($esOperaciones) {
            $grupoId = (int)$_SESSION['grupo_id'];
            $grupoFijo = $this->gruposModel->getById($grupoId);
            $grupos = $grupoFijo ? [$grupoFijo] : [];
            $puntoControlId = $grupoFijo ? (int)$grupoFijo['id_punto_control'] : $puntoControlId;
            $turnos = array_values(array_filter(
                $this->asistenciasRepository->getAllTurnos($puntoControlId),
                static fn(array $t): bool => (int)($t['id_grupo'] ?? 0) === $grupoId
            ));
        } else {
            $grupos = $this->obtenerGruposPorPunto($puntoControlId);
            $gruposIdsValidos = array_map(static fn(array $g): int => (int)$g['id_grupo'], $grupos);

            $grupoSolicitado = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== ''
                ? (int)$_GET['grupo_id']
                : null;

            $grupoId = ($grupoSolicitado !== null && in_array($grupoSolicitado, $gruposIdsValidos, true))
                ? $grupoSolicitado
                : null;

            $turnos = $this->asistenciasRepository->getAllTurnos($puntoControlId);
        }

        $turnosIdsValidos = array_map(static fn(array $t): int => (int)$t['id'], $turnos);
        $turnoSolicitado = isset($_GET['turno_id']) && $_GET['turno_id'] !== ''
            ? (int)$_GET['turno_id']
            : null;
        $turnoId = ($turnoSolicitado !== null && in_array($turnoSolicitado, $turnosIdsValidos, true))
            ? $turnoSolicitado
            : null;

        $asistencias = $this->asistenciaModel->getByDate(
            $fecha,
            $grupoId,
            $turnoId,
            $puntoControlId
        );

        $ultimoIdInicial = !empty($asistencias)
            ? max(array_column($asistencias, 'id'))
            : 0;

        $this->renderLayout('asistencias/index', [
            'anioActivo'      => $anioActivo,
            'puntoControlId'  => $puntoControlId,
            'fecha'           => $fecha,
            'grupoId'         => $grupoId,
            'turnoId'         => $turnoId,
            'grupos'          => $grupos,
            'turnos'          => $turnos,
            'esOperaciones'   => $esOperaciones,
            'asistencias'     => $asistencias,
            'ultimoIdInicial' => $ultimoIdInicial,
        ]);
    }

    /**
     * GET → Stream SSE para nuevas llegadas en tiempo real
     */
    public function stream(): void
    {
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $esOperaciones  = ($_SESSION['user_role'] ?? '') === 'operaciones' && !empty($_SESSION['grupo_id']);

        if ($esOperaciones) {
            $grupoId = (int)$_SESSION['grupo_id'];
            $grupoFijo = $this->gruposModel->getById($grupoId);
            $puntoControlId = $grupoFijo ? (int)$grupoFijo['id_punto_control'] : $puntoControlId;
        } else {
            $grupoId = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== ''
                ? (int)$_GET['grupo_id']
                : null;
        }

        $turnoId = isset($_GET['turno_id']) && $_GET['turno_id'] !== ''
            ? (int)$_GET['turno_id']
            : null;

        $fecha = $this->normalizarFechaPorAnio($_GET['fecha'] ?? null, $anioActivo);

        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int)$_SERVER['HTTP_LAST_EVENT_ID']
            : (int)($_GET['ultimo_id'] ?? 0);

        session_write_close();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        set_time_limit(0);

        $this->asistenciaStreamService->escucharNuevasLlegadas(
            $ultimoId,
            $fecha,
            $grupoId,
            $turnoId,
            $puntoControlId
        );

        exit;
    }

    /**
     * Garantiza que la fecha sea válida (YYYY-MM-DD) y pertenezca al ejercicio activo.
     */
    private function normalizarFechaPorAnio(?string $fechaInput, int $anioActivo): string
    {
        $anioActual = (int)date('Y');
        $fechaDefault = ($anioActivo === $anioActual)
            ? date('Y-m-d')
            : sprintf('%04d-01-01', $anioActivo);

        if ($fechaInput === null || trim($fechaInput) === '') {
            return $fechaDefault;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', trim($fechaInput));
        if (!$dt || $dt->format('Y-m-d') !== trim($fechaInput)) {
            return $fechaDefault;
        }

        if ((int)$dt->format('Y') !== $anioActivo) {
            return $fechaDefault;
        }

        return $dt->format('Y-m-d');
    }

    /**
     * Obtiene las empresas asociadas al Punto de Control activo.
     */
    private function obtenerGruposPorPunto(?int $puntoControlId): array
    {
        if ($puntoControlId === null || $puntoControlId <= 0) {
            return $this->gruposModel->getAll();
        }

        $todos = $this->gruposModel->getAll();
        // Si GruposModel::getAll() no devuelve id_punto_control, resolvemos por el catálogo completo
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT id_grupo, nombre, icono, activo, id_punto_control
            FROM grupos
            WHERE id_punto_control = :punto_control_id
            ORDER BY nombre ASC
        ");
        $stmt->execute([':punto_control_id' => $puntoControlId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function renderLayout(string $view, array $data): void
    {
        $data['view'] = $view;
        require __DIR__ . '/../views/layouts/main.php';
    }
}
