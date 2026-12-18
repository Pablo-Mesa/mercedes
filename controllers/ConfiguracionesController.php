<?php
/**
 * controllers/ConfiguracionesController.php
 * Gestión CRUD de Puntos de Control del sistema.
 */
require_once __DIR__ . '/../models/PuntoControlModel.php';
require_once __DIR__ . '/BaseController.php';

class ConfiguracionesController extends BaseController
{
    private PuntoControlModel $puntoModel;

    public function __construct()
    {
        $this->startSession();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }
        $this->puntoModel = new PuntoControlModel();
        $this->requireRole(['admin']);
    }

    /**
     * Listado de todos los Puntos de Control ($view = configuraciones/index).
     */
    public function index(): void
    {
        $puntos = $this->puntoModel->getAllFull();
        $view = 'configuraciones/index';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Formulario para crear un nuevo Punto de Control.
     */
    public function crear(): void
    {
        $punto = [
            'id'           => 0,
            'titulo'       => '',
            'barrio'       => '',
            'direccion'    => '',
            'contacto'     => '',
            'latitud'      => '-25.2637000',
            'longitud'     => '-57.5759000',
            'radio_metros' => 100,
            'activo'       => 1,
        ];
        $esNuevo = true;
        $view = 'configuraciones/puntodecontrol';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Formulario para editar un Punto de Control existente (?id=X).
     */
    public function editar(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $punto = $id > 0 ? $this->puntoModel->findById($id) : null;

        if (!$punto) {
            $_SESSION['error'] = 'El punto de control solicitado no existe.';
            $this->redirect(BASE_PATH . '/punto-control');
        }

        $esNuevo = false;
        $view = 'configuraciones/puntodecontrol';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Guardar Punto de Control (Crear o Actualizar vía POST JSON).
     */
    public function guardarPuntoControl(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        $data = [
            'titulo'    => trim((string)($_POST['titulo'] ?? '')),
            'barrio'    => trim((string)($_POST['barrio'] ?? '')),
            'direccion' => trim((string)($_POST['direccion'] ?? '')),
            'contacto'  => trim((string)($_POST['contacto'] ?? '')),
            'latitud'   => trim((string)($_POST['latitud'] ?? '')),
            'longitud'  => trim((string)($_POST['longitud'] ?? '')),
            'radio'     => trim((string)($_POST['radio'] ?? '100')),
            'activo'    => isset($_POST['activo']) && (string)$_POST['activo'] === '1' ? 1 : 0,
        ];

        if (!PuntoControlModel::isConfigured($data)) {
            $this->json([
                'success' => false,
                'message' => 'Completa título, barrio, dirección, ubicación en el mapa y un radio válido.'
            ], 422);
        }

        if ($id > 0) {
            $success = $this->puntoModel->update($id, $data);
            $this->json([
                'success'  => $success,
                'id'       => $id,
                'is_new'   => false,
                'message'  => $success ? 'Punto de control actualizado correctamente.' : 'Error al actualizar el punto de control.'
            ], $success ? 200 : 500);
        }

        $newId = $this->puntoModel->create($data);
        $this->json([
            'success'      => $newId !== false,
            'id'           => $newId ?: 0,
            'is_new'       => true,
            'redirect_url' => BASE_PATH . '/punto-control',
            'message'      => $newId !== false ? 'Punto de control creado correctamente.' : 'Error al crear el punto de control.'
        ], $newId !== false ? 200 : 500);
    }

    /**
     * Activar / Desactivar Punto de Control vía POST JSON.
     */
    public function toggleEstado(): void
    {
        $id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $activo = isset($_POST['activo']) ? (int)$_POST['activo'] : 0;

        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'ID inválido.'], 400);
        }

        $success = $this->puntoModel->toggleActivo($id, $activo);
        $this->json([
            'success' => $success,
            'message' => $success
                ? ($activo === 1 ? 'Punto de control activado.' : 'Punto de control desactivado.')
                : 'No se pudo cambiar el estado.'
        ], $success ? 200 : 500);
    }
}
