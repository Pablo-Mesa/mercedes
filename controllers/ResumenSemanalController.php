<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ProduccionModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../app/services/ResumenSemanalService.php';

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

        $this->produccionModel = new ProduccionModel();
        $this->resumenService  = new ResumenSemanalService($this->produccionModel);
        $this->gruposModel     = new GruposModel();
    }

    /**
     * Vista 1: Resumen semanal por Grupo/Empresa (lo que abona cada empresa).
     */
    public function empresas(): void
    {
        $semanaIso = $_GET['semana'] ?? null;
        $fechaRef  = $_GET['fecha'] ?? null;
        $grupoId   = isset($_GET['grupo']) && $_GET['grupo'] !== '' ? (int) $_GET['grupo'] : null;

        $rango   = $this->resumenService->resolverRangoSemana($semanaIso, $fechaRef);
        $resumen = $this->resumenService->obtenerResumenEmpresas(
            $rango['fecha_inicio'],
            $rango['fecha_fin'],
            $grupoId
        );

        $this->renderLayout('resumen_semanal/empresas', [
            'rango'    => $rango,
            'grupoId'  => $grupoId,
            'grupos'   => $this->gruposModel->getAll(),
            'empresas' => $resumen['empresas'],
            'totales'  => $resumen['totales'],
        ]);
    }

    /**
     * Vista 2: Liquidación semanal a Riders desglosada por empresa (-20%).
     */
    public function riders(): void
    {
        $semanaIso = $_GET['semana'] ?? null;
        $fechaRef  = $_GET['fecha'] ?? null;
        $grupoId   = isset($_GET['grupo']) && $_GET['grupo'] !== '' ? (int) $_GET['grupo'] : null;

        $rango       = $this->resumenService->resolverRangoSemana($semanaIso, $fechaRef);
        $liquidacion = $this->resumenService->obtenerLiquidacionRiders(
            $rango['fecha_inicio'],
            $rango['fecha_fin'],
            $grupoId
        );

        $this->renderLayout('resumen_semanal/riders', [
            'rango'              => $rango,
            'grupoId'            => $grupoId,
            'grupos'             => $this->gruposModel->getAll(),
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

        $riderId = isset($_GET['rider_id']) ? (int) $_GET['rider_id'] : 0;
        $fecha   = isset($_GET['fecha']) ? trim((string) $_GET['fecha']) : '';
        $grupoId = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== '' ? (int) $_GET['grupo_id'] : null;

        if ($riderId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Parámetros inválidos.']);
            return;
        }

        $detalle = $this->resumenService->obtenerDetalleServiciosDia($riderId, $fecha, $grupoId);

        echo json_encode([
            'ok'        => true,
            'servicios' => $detalle['servicios'],
            'totales'   => $detalle['totales'],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function renderLayout(string $view, array $data): void
    {
        $data['view'] = $view;
        require __DIR__ . '/../views/layouts/main.php';
    }

}
