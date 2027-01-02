<?php

require_once __DIR__ . '/../models/ProduccionModel.php';
require_once __DIR__ . '/../models/RiderModel.php';
require_once __DIR__ . '/../models/DetalleTarifaModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../helpers/TurnoHelper.php';
require_once __DIR__ . '/../app/services/ProduccionService.php';
require_once __DIR__ . '/../app/services/PdfService.php';
require_once __DIR__ . '/../app/services/ContextoService.php';

class ProduccionController extends BaseController
{
    private ProduccionModel $produccionModel;
    private ProduccionService $produccionService;
    private RiderModel $riderModel;
    private DetalleTarifaModel $detalleTarifaModel;

    public function __construct()
    {
        $this->startSession();

        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }

        $this->requireRole(['admin', 'operaciones']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');

        ContextoService::inicializar();

        $this->produccionModel = new ProduccionModel();
        $this->produccionService = new ProduccionService($this->produccionModel);

        $this->riderModel = new RiderModel();
        $this->detalleTarifaModel = new DetalleTarifaModel();
    }

    public function index(): void
    {
        $data = $this->buildIndexData();
        $this->renderLayout($data['view'], $data);
    }

    public function boardPopulatingMachine(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            echo 'Método no permitido.';
            return;
        }

        $rolUsuario     = (string) ($_SESSION['user_role'] ?? '');
        $esAdmin        = ($rolUsuario === 'admin');
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $fecha          = $this->normalizarFechaConMargenAnual(null, $anioActivo);
        $modo           = 'produccion';
        $cantidadRiders = 4;
        $resultado      = null;
        $error          = null;

        if ($method === 'POST') {
            $fecha          = trim((string) ($_POST['fecha'] ?? $fecha));
            $modo           = trim((string) ($_POST['modo'] ?? 'produccion'));
            $cantidadRiders = max(1, min(20, (int) ($_POST['cantidad_riders'] ?? 4)));
            $grupoId        = null;

            if ($rolUsuario === 'operaciones') {
                $grupoId = (int) ($_SESSION['grupo_id'] ?? 0);
                if ($grupoId <= 0) {
                    $error = 'Tu sesión no tiene un grupo válido para poblar datos.';
                } elseif (!in_array($modo, ['produccion', 'llegadas'], true)) {
                    $error = 'Tu rol solo permite poblar producción o llegadas de tu empresa.';
                }
            } elseif (!$esAdmin) {
                $error = 'No tienes permisos para ejecutar la Máquina Pobladora.';
            }

            if ($error === null) {
                try {
                    require_once __DIR__ . '/../app/services/SystemPopulatorService.php';
                    $pdo = $this->db ?? Database::getInstance()->getConnection();
                    $systemPopulator = new SystemPopulatorService($pdo, $this->produccionService);

                    switch ($modo) {
                        case 'completo':
                            $incluirProd = isset($_POST['incluir_produccion']);
                            $resultado = $systemPopulator->poblarSistemaCompleto(
                                $fecha,
                                (int) $_SESSION['user_id'],
                                $cantidadRiders,
                                $incluirProd
                            );
                            break;

                        case 'estructura':
                            $resultado = $systemPopulator->poblarEstructuraEnPuntoControl($puntoControlId);
                            break;

                        case 'riders':
                            $resultado = $systemPopulator->poblarRidersEnPuntoControl($puntoControlId, $cantidadRiders);
                            break;

                        case 'llegadas':
                            $creadas = $systemPopulator->poblarLlegadas(
                                $fecha,
                                $grupoId,
                                $grupoId === null ? $puntoControlId : null
                            );
                            $resultado = [
                                'modo'                => 'llegadas',
                                'asistencias_creadas' => $creadas,
                            ];
                            break;

                        case 'produccion':
                        default:
                            $resProd = $this->produccionService->poblarProduccion(
                                $fecha,
                                (int) $_SESSION['user_id'],
                                $grupoId,
                                $grupoId === null ? $puntoControlId : null
                            );
                            $resultado = array_merge(['modo' => 'produccion'], $resProd);
                            break;
                    }
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                } catch (Throwable $exception) {
                    error_log('[ProduccionController::boardPopulatingMachine] ' . $exception->getMessage());
                    $error = 'No se pudo completar el poblado: ' . $exception->getMessage();
                }
            }
        }

        $this->renderLayout('produccion/board_populating_machine', [
            'esAdmin'          => $esAdmin,
            'anioActivo'       => $anioActivo,
            'puntoControlId'   => $puntoControlId,
            'fechaMaquina'     => $fecha,
            'modoActual'       => $modo,
            'cantidadRiders'   => $cantidadRiders,
            'resultadoMaquina' => $resultado,
            'errorMaquina'     => $error,
        ]);
    }
    
    public function store(): void
    {
        $esOperaciones = ($_SESSION['user_role'] ?? '') === 'operaciones';
        $puntoControlId = ContextoService::getPuntoControlActivoId();

        $grupoId = $esOperaciones
            ? (int) ($_SESSION['grupo_id'] ?? 0)
            : (int) ($_POST['id_grupo'] ?? 0);

        if ($grupoId <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Debe seleccionar una empresa válida.',
            ], 400);
        }

        if (!$esOperaciones && !$this->grupoPerteneceAPunto($grupoId, $puntoControlId)) {
            $this->json([
                'success' => false,
                'message' => 'La empresa seleccionada no pertenece al Punto de Control activo.',
            ], 403);
        }

        $payload = [
            'id_usuario'        => $_SESSION['user_id'] ?? null,
            'id_rider'          => $_POST['id_rider'] ?? null,
            'id_detalle_tarifa' => $_POST['id_detalle_tarifa'] ?? null,
            'id_turno'          => $_POST['id_turno'] ?? null,
            'id_grupo'          => $grupoId,
            'id_accion'         => $_POST['id_accion'] ?? null,
            'total_factura'     => trim($_POST['total_factura'] ?? ''),
            'vuelto'            => trim($_POST['vuelto'] ?? ''),
            'fecha_creacion'    => $_POST['fecha_creacion'] ?? date('Y-m-d H:i:s'),
        ];

        $errors = $this->produccionService->validarRegistro($payload);

        if (!empty($errors)) {
            $this->json([
                'success' => false,
                'message' => implode(' ', $errors),
            ], 400);
        }

        $success = $this->produccionService->registrar($payload);

        $this->json([
            'success' => $success,
            'message' => $success
                ? 'Producción registrada correctamente.'
                : 'No se pudo guardar la producción.',
        ]);
    }

    public function detalle(): void
    {
        $riderId = (int) ($_GET['rider'] ?? $_GET['id'] ?? 0);
        $fecha = $_GET['fecha'] ?? null;

        if ($riderId <= 0) {
            $this->json(['error' => 'Rider inválido'], 400);
        }

        $esOperaciones = ($_SESSION['user_role'] ?? '') === 'operaciones';
        $grupoId = $esOperaciones ? (int) ($_SESSION['grupo_id'] ?? 0) : null;
        $puntoControlId = $esOperaciones ? null : ContextoService::getPuntoControlActivoId();

        $this->json($this->produccionModel->getProduccionesByRider($riderId, $fecha, $grupoId, $puntoControlId));
    }

    public function rendicionUpdate(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id <= 0) {
            $this->json(['success' => false, 'error' => 'ID inválido'], 400);
        }

        $this->json($this->produccionService->actualizarRendicion($id, $estado));
    }

    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $this->produccionModel->delete($id);
            $_SESSION['success'] = 'Producción eliminada.';
        }

        $this->redirect(BASE_PATH . '/produccion?vista=tarjetas');
    }

    public function getRidersByGrupoAjax(): void
    {
        $grupoId = $this->resolverGrupoPermitidoAjax((int) ($_GET['grupo'] ?? 0));
        $this->json($grupoId > 0 ? $this->produccionModel->getRidersByGrupo($grupoId) : []);
    }

    public function getTarifasByGrupoAjax(): void
    {
        $grupoId = $this->resolverGrupoPermitidoAjax((int) ($_GET['grupo'] ?? 0));
        $this->json($grupoId > 0 ? $this->detalleTarifaModel->getByGrupo($grupoId) : []);
    }

    public function getTurnosByGrupoAjax(): void
    {
        $grupoId = $this->resolverGrupoPermitidoAjax((int) ($_GET['grupo'] ?? 0));
        $this->json($grupoId > 0 ? $this->produccionModel->getTurnosByGrupo($grupoId) : []);
    }

    public function byRider(): void
    {
        $riderId = (int) ($_GET['id'] ?? 0);
        $fecha = $_GET['fecha'] ?? null;

        if ($riderId <= 0) {
            $this->json(['error' => 'Rider inválido'], 400);
        }

        $esOperaciones = ($_SESSION['user_role'] ?? '') === 'operaciones';
        $grupoId = $esOperaciones ? (int) ($_SESSION['grupo_id'] ?? 0) : null;
        $puntoControlId = $esOperaciones ? null : ContextoService::getPuntoControlActivoId();

        $this->json($this->produccionModel->getProduccionesByRider($riderId, $fecha, $grupoId, $puntoControlId));
    }
    private function buildIndexData(): array
    {
        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $esOperaciones  = ($_SESSION['user_role'] ?? '') === 'operaciones' && !empty($_SESSION['grupo_id']);

        $fecha  = $this->normalizarFechaConMargenAnual($_GET['fecha'] ?? null, $anioActivo);
        $turno  = isset($_GET['turno']) && $_GET['turno'] !== '' ? (int) $_GET['turno'] : null;
        $rider  = isset($_GET['rider']) && $_GET['rider'] !== '' ? (int) $_GET['rider'] : null;
        $accion = isset($_GET['accion']) && $_GET['accion'] !== '' ? (int) $_GET['accion'] : null;
        $vista  = $_GET['vista'] ?? 'tarjetas';

        $view = $vista === 'tarjetas' ? 'produccion/cards' : 'produccion/index';

        if ($esOperaciones) {
            $grupoFijoId = (int) $_SESSION['grupo_id'];
            $grupoFijo = (new GruposModel())->getById($grupoFijoId);
            $puntoFiltro = null;
            $grupoFiltro = $grupoFijoId;
        } else {
            $grupoFijo = null;
            $puntoFiltro = $puntoControlId;
            $grupoFiltro = null;
        }

        $data = [
            'anioActivo'      => $anioActivo,
            'puntoControlId'  => $puntoControlId,
            'fecha'           => $fecha,
            'turno'           => $turno,
            'rider'           => $rider,
            'accion'          => $accion,
            'vista'           => $vista,
            'view'            => $view,
            'ultimoIdInicial' => $this->produccionModel->getMaxIdByFecha($fecha, $puntoFiltro, $grupoFiltro),
        ];

        $produccionesResumen = $this->produccionModel->getProduccionesConDetalle(
            $fecha,
            $turno,
            $rider,
            $accion,
            $puntoFiltro
        );
        $data['produccionesResumen'] = $produccionesResumen;

        $produccionesResumenTotales = $this->produccionService->getProduccionPorFecha($fecha, $puntoFiltro);
        $resumenPorGrupo = $this->produccionService->getResumenPorGrupo($produccionesResumenTotales);

        if ($vista === 'tarjetas') {
            $produccionesPorRider = [];
            foreach ($produccionesResumen as $grupo) {
                foreach ($grupo['riders'] as $p) {
                    $riderId = $p['rider_id'];

                    if (!isset($produccionesPorRider[$riderId])) {
                        $produccionesPorRider[$riderId] = [
                            'rider_id'     => $riderId,
                            'rider_nombre' => $p['rider_nombre'],
                            'rider_foto'   => $p['rider_foto'] ?? 'default.png',
                            'facturas'     => [],
                            'total_tarifa' => 0,
                        ];
                    }

                    $produccionesPorRider[$riderId]['facturas'] = array_merge(
                        $produccionesPorRider[$riderId]['facturas'],
                        $p['facturas']
                    );
                    $produccionesPorRider[$riderId]['total_tarifa'] += (float) $p['total_tarifa'];
                }
            }
            $data['produccionesPorRider'] = $produccionesPorRider;
        } else {
            $data['producciones'] = $this->produccionModel->getProduccionesFiltradas($fecha, $turno, $rider, $accion);
        }

        if (!$esOperaciones) {
            $grupos = $this->obtenerGruposPorPunto($puntoControlId);
            $gruposIdsValidos = array_map(static fn(array $g): int => (int) $g['id_grupo'], $grupos);

            $grupoSolicitado = (int) ($_POST['id_grupo'] ?? $_GET['grupo'] ?? 0);
            $grupoId = ($grupoSolicitado > 0 && in_array($grupoSolicitado, $gruposIdsValidos, true))
                ? $grupoSolicitado
                : null;

            if ($grupoId) {
                $data['riders']        = $this->produccionModel->getRidersByGrupo($grupoId);
                $data['tarifas']       = $this->produccionModel->getTarifasByGrupo($grupoId);
                $data['turnos']        = $this->produccionModel->getTurnosByGrupo($grupoId);
                $data['resumenGlobal'] = $this->produccionModel->getProduccionResumenPorGrupo($fecha, $grupoId);
            } else {
                $data['riders']        = [];
                $data['tarifas']       = [];
                $data['turnos']        = [];
                $data['resumenGlobal'] = $this->produccionModel->getProduccionResumenGlobal($fecha, $puntoControlId);
            }
        } else {
            $grupos = [];
            $grupoId = (int) $_SESSION['grupo_id'];
            $data['riders']        = $grupoId ? $this->produccionModel->getRidersByGrupo($grupoId) : [];
            $data['tarifas']       = $grupoId ? $this->produccionModel->getTarifasByGrupo($grupoId) : [];
            $data['turnos']        = $grupoId ? $this->produccionModel->getTurnosByGrupo($grupoId) : [];
            $data['resumenGlobal'] = $this->produccionModel->getProduccionResumenPorGrupo($fecha, $grupoId);

            if (!empty($grupoFijo['icono'])) {
                $data['grupoIcono'] = BASE_PATH . '/public/uploads/grupos/' . $grupoFijo['icono'];
            }
        }

        $data['grupos']          = $grupos;
        $data['acciones']        = $this->produccionModel->getAccionesRider();
        $data['turnoActualId']   = TurnoHelper::getTurnoActual($data['turnos']);
        $data['resumenPorGrupo'] = $resumenPorGrupo;

        return $data;
    }

    private function renderLayout(string $view, array $data): void
    {
        $data['view'] = $view;
        require __DIR__ . '/../views/layouts/main.php';
    }
    public function stream(): void
    {
        require_once __DIR__ . '/../helpers/SseStreamHelper.php';

        $anioActivo     = ContextoService::getAnioActivo();
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $rol            = $_SESSION['user_role'] ?? '';
        $grupoId        = null;

        if ($rol === 'operaciones') {
            $grupoId = (int) ($_SESSION['grupo_id'] ?? 0);
            $puntoControlId = null;
        } elseif ($rol === 'admin' && !empty($_GET['grupo'])) {
            $grupoSolicitado = (int) $_GET['grupo'];
            if ($this->grupoPerteneceAPunto($grupoSolicitado, $puntoControlId)) {
                $grupoId = $grupoSolicitado;
            }
        }

        $fecha = $this->normalizarFechaConMargenAnual($_GET['fecha'] ?? null, $anioActivo);
        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int) $_SERVER['HTTP_LAST_EVENT_ID']
            : (int) ($_GET['ultimo_id'] ?? 0);

        SseStreamHelper::iniciarCabeceras();
        SseStreamHelper::ejecutarBucle(
            $ultimoId,
            'nueva_produccion',
            function ($idActual) use ($fecha, $grupoId, $puntoControlId) {
                return $this->produccionModel->getNuevasProduccionesSSE(
                    $idActual,
                    $fecha,
                    $grupoId,
                    null,
                    $puntoControlId
                );
            },
            25,
            function () use ($fecha, $grupoId, $puntoControlId) {
                return $this->produccionModel->getHuellaEstadoDia(
                    $fecha,
                    $grupoId,
                    null,
                    $puntoControlId
                );
            }
        );
        exit;
    }

    /**
     * Valida fecha YYYY-MM-DD permitiendo navegar dentro del ejercicio activo
     * más el margen de transición de semana puente (25-dic año anterior a 07-ene año siguiente).
     */
    private function normalizarFechaConMargenAnual(?string $fechaInput, int $anioActivo): string
    {
        $anioActual = (int) date('Y');
        $fechaDefault = ($anioActivo === $anioActual)
            ? date('Y-m-d')
            : sprintf('%04d-01-01', $anioActivo);

        if ($fechaInput === null || trim($fechaInput) === '') {
            return $fechaDefault;
        }

        $fechaLimpia = trim($fechaInput);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fechaLimpia);
        if (!$dt || $dt->format('Y-m-d') !== $fechaLimpia) {
            return $fechaDefault;
        }

        $minPermitida = sprintf('%04d-12-25', $anioActivo - 1);
        $maxPermitida = sprintf('%04d-01-07', $anioActivo + 1);

        if ($fechaLimpia < $minPermitida || $fechaLimpia > $maxPermitida) {
            return $fechaDefault;
        }

        return $fechaLimpia;
    }

    /**
     * Obtiene las empresas asociadas al Punto de Control activo.
     */
    private function obtenerGruposPorPunto(?int $puntoControlId): array
    {
        if ($puntoControlId === null || $puntoControlId <= 0) {
            return (new GruposModel())->getAll();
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
     * Verifica que un grupo exista y pertenezca al Punto de Control activo.
     */
    private function grupoPerteneceAPunto(int $grupoId, ?int $puntoControlId): bool
    {
        if ($grupoId <= 0) {
            return false;
        }

        $grupo = (new GruposModel())->getById($grupoId);
        if (!$grupo) {
            return false;
        }

        if ($puntoControlId === null || $puntoControlId <= 0) {
            return true;
        }

        return (int) ($grupo['id_punto_control'] ?? 0) === $puntoControlId;
    }

    /**
     * Resuelve el ID de grupo autorizado para consultas AJAX de modal.
     */
    private function resolverGrupoPermitidoAjax(int $grupoSolicitado): int
    {
        if (($_SESSION['user_role'] ?? '') === 'operaciones') {
            return (int) ($_SESSION['grupo_id'] ?? 0);
        }

        $puntoControlId = ContextoService::getPuntoControlActivoId();
        return $this->grupoPerteneceAPunto($grupoSolicitado, $puntoControlId)
            ? $grupoSolicitado
            : 0;
    }
}
