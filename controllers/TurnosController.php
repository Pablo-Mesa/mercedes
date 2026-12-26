<?php
/**
 * controllers/TurnosController.php
 * Controlador para gestionar turnos asociados a grupos dentro del Punto de Control activo.
 */
require_once __DIR__ . '/../models/TurnoModel.php';
require_once __DIR__ . '/../models/GruposModel.php';
require_once __DIR__ . '/../helpers/UploadHelper.php';
require_once __DIR__ . '/../app/services/ContextoService.php';

class TurnosController extends BaseController
{
    private TurnoModel $turnoModel;
    private GruposModel $grupoModel;

    public function __construct()
    {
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

    /**
     * Lista turnos de un grupo específico (?id=X) o la vista general filtrada por Punto de Control (/turnos).
     */
    public function index(): void
    {
        $id_grupo = (int)($_GET['id'] ?? 0);

        if ($id_grupo > 0) {
            $grupo = $this->validarGrupoEnContextoActivo($id_grupo);
            $turnos = $this->turnoModel->getByGrupo($id_grupo);
            $view = 'turnos/index';
        } else {
            $puntoControlId = ContextoService::getPuntoControlActivoId();
            $grupos = $this->grupoModel->getAllByPuntoControl($puntoControlId);
            $turnosPorGrupo = [];

            foreach ($grupos as $g) {
                $turnosPorGrupo[$g['id_grupo']] = $this->turnoModel->getByGrupo((int)$g['id_grupo']);
            }

            $view = 'turnos/general';
        }

        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Endpoint JSON para actualizar en vivo la vista general de turnos al cambiar el Punto de Control.
     */
    public function listarPorContexto(): void
    {
        $puntoControlId = ContextoService::getPuntoControlActivoId();
        $grupos = $this->grupoModel->getAllByPuntoControl($puntoControlId);
        $resultado = [];

        foreach ($grupos as $g) {
            $idGrupo = (int)$g['id_grupo'];
            $resultado[] = [
                'id_grupo' => $idGrupo,
                'nombre' => $g['nombre'],
                'icono' => $g['icono'] ?? '',
                'activo' => (int)($g['activo'] ?? 1),
                'turnos' => $this->turnoModel->getByGrupo($idGrupo)
            ];
        }

        $this->json([
            'success' => true,
            'punto_control_id' => $puntoControlId,
            'grupos' => $resultado
        ]);
    }

    /**
     * Muestra formulario de creación de turno para un grupo del contexto activo.
     */
    public function create(): void
    {
        $id_grupo = (int)($_GET['id_grupo'] ?? 0);
        $grupo = $this->validarGrupoEnContextoActivo($id_grupo);

        $view = 'turnos/form';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Guarda un nuevo turno validando que el grupo pertenezca al Punto de Control activo.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $_SESSION['error'] = 'El archivo enviado supera el tamaño máximo permitido.';
            header('Location: ' . BASE_PATH . '/turnos');
            exit;
        }

        $idGrupo = (int)($_POST['id_grupo'] ?? 0);
        $this->validarGrupoEnContextoActivo($idGrupo);

        $turno = trim($_POST['turno'] ?? '');
        $horaInicio = $_POST['hora_inicio'] ?? '';
        $horaFin = $_POST['hora_fin'] ?? '';

        $minutosAnticipacion = (int)($_POST['minutos_anticipacion'] ?? 15);
        $minutosPermitidos = [0, 5, 10, 15, 30];
        if (!in_array($minutosAnticipacion, $minutosPermitidos, true)) {
            $minutosAnticipacion = 15;
        }

        if ($turno === '' || $horaInicio === '' || $horaFin === '') {
            header('Location: ' . BASE_PATH . '/turnos?id=' . $idGrupo . '&error=campos_incompletos');
            exit;
        }

        $data = [
            'turno' => $turno,
            'hora_inicio' => $horaInicio,
            'minutos_anticipacion' => $minutosAnticipacion,
            'hora_fin' => $horaFin,
            'id_grupo' => $idGrupo
        ];

        $icono = UploadHelper::upload($_FILES['icono'] ?? [], 'turnos');
        if ($icono !== null) {
            $data['url_icono'] = BASE_PATH . '/public/assets/icons/' . $icono;
        } else {
            $data['url_icono'] = !empty($_POST['url_icono']) ? $_POST['url_icono'] : null;
        }

        $this->turnoModel->insert($data);
        header('Location: ' . BASE_PATH . '/turnos?id=' . $data['id_grupo']);
        exit;
    }

    /**
     * Muestra formulario de edición de turno validando el contexto del grupo.
     */
    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $turno = $this->turnoModel->getById($id);

        if (!$turno) {
            $this->redirect(BASE_PATH . '/turnos');
            return;
        }

        $grupo = $this->validarGrupoEnContextoActivo((int)$turno['id_grupo']);

        $view = 'turnos/form';
        require __DIR__ . '/../views/layouts/main.php';
    }

    /**
     * Actualiza un turno existente validando el contexto del grupo.
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            header('Location: ' . BASE_PATH . '/turnos');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $turnoActual = $this->turnoModel->getById($id);
        if (!$turnoActual) {
            $this->redirect(BASE_PATH . '/turnos');
            return;
        }

        $idGrupo = (int)$turnoActual['id_grupo'];
        $this->validarGrupoEnContextoActivo($idGrupo);

        $turno = trim($_POST['turno'] ?? '');
        $horaInicio = $_POST['hora_inicio'] ?? '';
        $horaFin = $_POST['hora_fin'] ?? '';

        $minutosPermitidos = [0, 5, 10, 15, 30];
        $minutosAnticipacion = (int)($_POST['minutos_anticipacion'] ?? 15);
        if (!in_array($minutosAnticipacion, $minutosPermitidos, true)) {
            $minutosAnticipacion = 15;
        }

        if ($id === 0 || $turno === '' || $horaInicio === '') {
            header('Location: ' . BASE_PATH . '/turnos?id=' . $idGrupo);
            exit;
        }

        if (isset($_FILES['icono']) && $_FILES['icono']['error'] !== UPLOAD_ERR_OK && $_FILES['icono']['error'] !== UPLOAD_ERR_NO_FILE) {
            header('Location: ' . BASE_PATH . '/turnos?id=' . $idGrupo);
            exit;
        }

        $data = [
            'turno' => $turno,
            'hora_inicio' => $horaInicio,
            'minutos_anticipacion' => $minutosAnticipacion,
            'hora_fin' => $horaFin,
            'id_grupo' => $idGrupo
        ];

        $icono = UploadHelper::upload($_FILES['icono'] ?? [], 'turnos');
        if ($icono !== null) {
            $data['url_icono'] = BASE_PATH . '/public/assets/icons/' . $icono;
        } else {
            $data['url_icono'] = !empty($_POST['url_icono']) ? $_POST['url_icono'] : null;
        }

        $this->turnoModel->update($id, $data);
        header('Location: ' . BASE_PATH . '/turnos?id=' . $data['id_grupo']);
        exit;
    }

    /**
     * Activar / Desactivar turno validando contexto.
     */
    public function toggleStatus(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $turno = $this->turnoModel->getById($id);

        if (!$turno) {
            $this->redirect(BASE_PATH . '/turnos');
            return;
        }

        $idGrupo = (int)$turno['id_grupo'];
        $this->validarGrupoEnContextoActivo($idGrupo);

        $this->turnoModel->toggleTurnoStatus($id);
        $_SESSION['success'] = 'Estado de turno actualizado correctamente.';

        header('Location: ' . BASE_PATH . '/turnos?id=' . $idGrupo);
        exit;
    }
}
