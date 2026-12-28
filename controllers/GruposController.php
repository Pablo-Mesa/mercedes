<?php
/**
 * controllers/GruposController.php
 * CRUD completo de grupos, exclusivo para el rol 'admin'.
 */
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../models/GrupoEncabezadoTarifaModel.php';
require_once __DIR__ . '/../app/services/ContextoService.php';
require_once __DIR__ . '/BaseController.php';

class GruposController extends BaseController {

    private GruposModel $grupoModel;

    public function __construct() {
        $this->startSession();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }
        $this->grupoModel = new GruposModel();
        $this->requireRole(['admin']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');
    }

    public function index(): void
    {
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $grupos = $this->grupoModel->getAllByPuntoControl($puntoControlId);
        $view = 'grupos/index';
        require __DIR__ . '/../views/layouts/main.php';
    }

    public function listarPorContexto(): void
    {
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $grupos = $this->grupoModel->getAllByPuntoControl($puntoControlId);
        $this->json([
            'success' => true,
            'punto_control_id' => $puntoControlId,
            'grupos' => $grupos
        ]);
    }

    public function create()
    {
        $grupo = null;
        $formAction = BASE_PATH . '/grupos/crear';

        // Cargar puntos de control dinámicamente y el punto activo en sesión
        $puntosControlModel = new PuntoControlModel();
        $puntosControl = $puntosControlModel->getAll();
        $puntoControlActivoId = ContextoService::getPuntoControlActivoId();

        $view = 'grupos/form';
        require __DIR__ . '/../views/layouts/main.php';
    }

    public function edit(): void {
        $id = (int)($_GET['id'] ?? 0);
        $grupo = $this->grupoModel->getById($id);
        $formAction = BASE_PATH . '/grupos/editar?id=' . $id;

        // Cargar puntos de control dinámicamente
        $puntosControlModel = new PuntoControlModel();
        $puntosControl = $puntosControlModel->getAll();

        $view = 'grupos/form';
        require __DIR__ . '/../views/layouts/main.php';
    }


    public function store(): void {
        try {
            $data = $this->procesarDatos();
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect(BASE_PATH . '/grupos/crear');
        }

        $this->grupoModel->insert($data);
        header('Location: ' . BASE_PATH . '/grupos');
        exit;
    }

    public function update(): void {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        try {
            $data = $this->procesarDatos();
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect(BASE_PATH . '/grupos/editar?id=' . $id);
        }

        $this->grupoModel->update($id, $data);
        header('Location: ' . BASE_PATH . '/grupos');
        exit;
    }

    public function delete() {
        $id = (int)($_POST['id'] ?? 0);
        $this->grupoModel->delete($id);
        header('Location: ' . BASE_PATH . '/grupos');
        exit;
    }

    private function procesarDatos(): array {
        $icono = null;

        if (!empty($_POST['reset_icono'])) {
            $icono = 'default.png';
        } elseif (!empty($_FILES['icono']['name'])) {
            $icono = UploadHelper::upload($_FILES['icono'], 'grupos');
        }

        return [
            'id_punto_control' => (int)($_POST['id_punto_control'] ?? 0),
            'nombre' => trim($_POST['nombre']),
            'descripcion' => trim($_POST['descripcion']),
            'icono' => $icono ?? 'default.png',
            'activo' => (int)($_POST['activo'] ?? 1),
        ];
    }    
    
    public function guardarTarifas(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $this->validarGrupoEnContextoActivo($id);

        $encabezadosSeleccionados = $_POST['encabezados'] ?? [];

        $grupoEncabezadoModel = new GrupoEncabezadoTarifaModel();
        $grupoEncabezadoModel->syncEncabezados($id, $encabezadosSeleccionados);

        $_SESSION['success'] = 'Tarifas asignadas correctamente.';
        header('Location: ' . BASE_PATH . '/grupos');
        exit;
    }

    /**
     * Verifica que el grupo exista y pertenezca al Punto de Control activo en sesión.
     */
    private function validarGrupoEnContextoActivo(int $idGrupo): array
    {
        $puntoControlActivoId = ContextoService::getPuntoControlActivoId();
        $grupo = $this->grupoModel->getById($idGrupo);

        if (!$grupo || (int)$grupo['id_punto_control'] !== $puntoControlActivoId) {
            $_SESSION['error'] = 'La empresa seleccionada no pertenece al Punto de Control activo.';
            $this->redirect(BASE_PATH . '/grupos');
            exit;
        }

        return $grupo;
    }

    public function asignarTarifas(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $grupo = $this->validarGrupoEnContextoActivo($id);

        $encabezadoModel = new EncabezadoTarifaModel();
        $encabezados = $encabezadoModel->getAll();

        $grupoEncabezadoModel = new GrupoEncabezadoTarifaModel();
        $encabezadosAsignados = $grupoEncabezadoModel->getEncabezadosByGrupo($id);

        $view = 'grupos/tarifas';
        require __DIR__ . '/../views/layouts/main.php';
    }
   

}