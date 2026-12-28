<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ProduccionModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../app/services/ResumenSemanalService.php';
require_once __DIR__ . '/../app/services/ContextoService.php';

class ResumenSemanalController extends BaseController
{
    private ProduccionModel $produccionModel;
    private ResumenSemanalService $resumenService;
    private GruposModel $gruposModel;

    public function __construct()
    {
        $this->startSession();

        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }

        $this->requireRole(['admin']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');

        ContextoService::inicializar();

        $this->produccionModel = new ProduccionModel();
        $this->resumenService  = new ResumenSemanalService($this->produccionModel);
        $this->gruposModel     = new GruposModel();
    }

    /**
     * Vista 1: Resumen semanal por Grupo/Empresa (lo que abona cada empresa).
     */
    public function empresas(): void
    {
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        $semanaIso = $_GET['semana'] ?? null;
        $fechaRef  = $_GET['fecha'] ?? null;

        $grupos  = $this->obtenerGruposPorPunto($puntoControlId);
        $grupoId = $this->resolverGrupoPermitido(
            isset($_GET['grupo']) && $_GET['grupo'] !== '' ? (int) $_GET['grupo'] : null,
            $grupos
        );

        $rango   = $this->resumenService->resolverRangoSemana($semanaIso, $fechaRef, $anioActivo);
        $resumen = $this->resumenService->obtenerResumenEmpresas(
            $rango['fecha_inicio'],
            $rango['fecha_fin'],
            $grupoId,
            $puntoControlId
        );

        $this->renderLayout('resumen_semanal/empresas', [
            'anioActivo'     => $anioActivo,
            'puntoControlId' => $puntoControlId,
            'rango'          => $rango,
            'grupoId'        => $grupoId,
            'grupos'         => $grupos,
            'empresas'       => $resumen['empresas'],
            'totales'        => $resumen['totales'],
        ]);
    }

    /**
     * Vista 2: Liquidación semanal a Riders desglosada por empresa (-20%).
     */
    public function riders(): void
    {
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        $semanaIso = $_GET['semana'] ?? null;
        $fechaRef  = $_GET['fecha'] ?? null;

        $grupos  = $this->obtenerGruposPorPunto($puntoControlId);
        $grupoId = $this->resolverGrupoPermitido(
            isset($_GET['grupo']) && $_GET['grupo'] !== '' ? (int) $_GET['grupo'] : null,
            $grupos
        );

        $rango       = $this->resumenService->resolverRangoSemana($semanaIso, $fechaRef, $anioActivo);
        $liquidacion = $this->resumenService->obtenerLiquidacionRiders(
            $rango['fecha_inicio'],
            $rango['fecha_fin'],
            $grupoId,
            $puntoControlId
        );

        $this->renderLayout('resumen_semanal/riders', [
            'anioActivo'         => $anioActivo,
            'puntoControlId'     => $puntoControlId,
            'rango'              => $rango,
            'grupoId'            => $grupoId,
            'grupos'             => $grupos,
            'riders'             => $liquidacion['riders'],
            'totales'            => $liquidacion['totales'],
            'porcentajeComision' => $liquidacion['porcentaje_comision'],
        ]);
    }

    /**
     * Endpoint JSON: Lista puntual de servicios de un rider en una fecha (Nivel 2 del modal).
     */
    public function detalleDia(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $riderId = isset($_GET['rider_id']) ? (int) $_GET['rider_id'] : 0;
        $fecha   = isset($_GET['fecha']) ? trim((string) $_GET['fecha']) : '';

        if ($riderId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Parámetros inválidos.']);
            return;
        }

        $grupos  = $this->obtenerGruposPorPunto($puntoControlId);
        $grupoId = $this->resolverGrupoPermitido(
            isset($_GET['grupo_id']) && $_GET['grupo_id'] !== '' ? (int) $_GET['grupo_id'] : null,
            $grupos
        );

        $detalle = $this->resumenService->obtenerDetalleServiciosDia(
            $riderId,
            $fecha,
            $grupoId,
            $puntoControlId
        );

        echo json_encode([
            'ok'        => true,
            'servicios' => $detalle['servicios'],
            'totales'   => $detalle['totales'],
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Obtiene las empresas asociadas al Punto de Control activo.
     */
    private function obtenerGruposPorPunto(?int $puntoControlId): array
    {
        if ($puntoControlId === null || $puntoControlId <= 0) {
            return $this->gruposModel->getAll();
        }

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

    /**
     * Valida que el grupo solicitado pertenezca al Punto de Control activo.
     */
    private function resolverGrupoPermitido(?int $grupoId, array $gruposPermitidos): ?int
    {
        if ($grupoId === null || $grupoId <= 0) {
            return null;
        }

        foreach ($gruposPermitidos as $g) {
            if ((int) ($g['id_grupo'] ?? 0) === $grupoId) {
                return $grupoId;
            }
        }

        return null;
    }

    private function renderLayout(string $view, array $data): void
    {
        $data['view'] = $view;
        require __DIR__ . '/../views/layouts/main.php';
    }
}
