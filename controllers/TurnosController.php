<?php
/**
 * controllers/TurnosController.php
 * Controlador para gestionar turnos asociados a grupos.
 */
require_once __DIR__ . '/../models/TurnoModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../helpers/UploadHelper.php';

class TurnosController extends BaseController
{
    private TurnoModel $turnoModel;
    private GruposModel $grupoModel;

    public function __construct(){
        $this->startSession();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect(BASE_PATH . '/login');
        }
        $this->turnoModel = new TurnoModel();
        $this->grupoModel = new GruposModel();
        $this->requireRole(['admin']);
        $this->requireToolEnabled('tool_cuaderno_enabled', 'El Cuaderno está desactivado.');
    }

    /**
     * Lista todos los turnos de un grupo.
     */
    public function index(): void
    {
        $id_grupo = (int)($_GET['id'] ?? 0);

        if ($id_grupo > 0) {
            // Vista normal de turnos por grupo
            $grupo = $this->grupoModel->getById($id_grupo);
            $turnos = $this->turnoModel->getByGrupo($id_grupo);
            $view = 'turnos/index';
        } else {
            // Vista general de todos los turnos agrupados por grupo
            $grupos = $this->grupoModel->getAll();
            $turnosPorGrupo = [];

            foreach ($grupos as $g) {
                $turnosPorGrupo[$g['id_grupo']] = $this->turnoModel->getByGrupo($g['id_grupo']);
            }

            $view = 'turnos/general';
        }

        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Muestra formulario de creación de turno.
     */
    public function create(): void
    {
        $id_grupo = (int)($_GET['id_grupo'] ?? 0);
        $grupo = $this->grupoModel->getById($id_grupo);

        $view = 'turnos/form';
        require __DIR__ . '/../views/layouts/main.php';
    }    

    public function store(): void
    {
        // 1. Detectar si el archivo superó el límite post_max_size del servidor
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            // Opcional: guardar mensaje en sesión -> $_SESSION['error'] = "El archivo es demasiado pesado.";
            header("Location: " . BASE_PATH . "/grupos?error=archivo_muy_grande");
            exit;
        }

        // 2. Obtener datos de forma segura usando el operador ?? para evitar "Undefined array key"
        $idGrupo = isset($_POST['id_grupo']) ? (int)$_POST['id_grupo'] : 0;
        $turno = trim($_POST['turno'] ?? '');
        $horaInicio = $_POST['hora_inicio'] ?? '';
        $horaFin = $_POST['hora_fin'] ?? '';

        // 3. Validar que los campos obligatorios no lleguen vacíos antes de tocar la BD
        if ($turno === '' || $horaInicio === '' || $horaFin === '' || $idGrupo === 0) {
            header("Location: " . BASE_PATH . "/turnos?id=" . $idGrupo . "&error=campos_incompletos");
            exit;
        }

        $data = [
            'turno' => $turno,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'id_grupo' => $idGrupo
        ];

        // 4. Procesar la subida de imagen
        $icono = UploadHelper::upload($_FILES['icono'] ?? [], 'turnos');
        if ($icono !== null) {
            $data['url_icono'] = BASE_PATH . '/public/assets/icons/' . $icono;
        } else {
            $data['url_icono'] = !empty($_POST['url_icono']) ? $_POST['url_icono'] : null;
        }

        $this->turnoModel->insert($data);
        header("Location: " . BASE_PATH . "/turnos?id=" . $data['id_grupo']);
        exit;
    }

    /**
     * Muestra formulario de edición de turno.
     */
    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $turno = $this->turnoModel->getById($id);

        if (!$turno) {
            $this->redirect(BASE_PATH . '/turnos');
            return;
        }

        $view = 'turnos/form';
        require_once __DIR__ . '/../views/layouts/main.php';
    }
    
    /**
     * Actualiza un turno existente.
     */
    public function update(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'turno' => $_POST['turno'],
            'hora_inicio' => $_POST['hora_inicio'],
            'hora_fin' => $_POST['hora_fin'],
            'id_grupo' => (int)$_POST['id_grupo']
        ];

        $icono = UploadHelper::upload($_FILES['icono'] ?? [], 'turnos');
        if ($icono !== null) {
            $data['url_icono'] = BASE_PATH . '/public/assets/icons/' . $icono;
        } else {
            // Mantener el icono actual si no se subió uno nuevo
            $data['url_icono'] = $_POST['url_icono'] ?? null;
        }

        $this->turnoModel->update($id, $data);
        header("Location: " . BASE_PATH . "/turnos?id=" . $data['id_grupo']);
        exit;
    }

    /**
     * Elimina un turno.
     */
    public function delete(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $turno = $this->turnoModel->getById($id);

        if ($turno) {
            $this->turnoModel->delete($id);
            header("Location: " . BASE_PATH . "/turnos?id=" . $turno['id_grupo']);
            exit;
        }
    }


    /** Activar/Desactivar Turnos */
    public function toggleStatus(): void {
        $id = (int)($_GET['id'] ?? 0);
        $turno = $this->turnoModel->getById($id);
        if ($id) {
            $this->turnoModel->toggleTurnoStatus($id);
            $_SESSION['success'] = 'Estado de turno actualizado correctamente.';
        }
        header("Location: " . BASE_PATH . "/turnos?id=" . $turno['id_grupo']);
        exit;
    }


}
