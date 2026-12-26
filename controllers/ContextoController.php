<?php
/**
 * controllers/ContextoController.php
 * Endpoint JSON para actualizar Ejercicio y Punto de Control en sesión sin recargar página.
 */
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../app/services/ContextoService.php';

class ContextoController extends BaseController
{
    public function __construct()
    {
        $this->startSession();
        if (!isset($_SESSION['user_id'])) {
            $this->json(['success' => false, 'message' => 'Sesión expirada.'], 401);
        }
        $this->requireRole(['admin']);
    }

    public function actualizar(): void
    {
        $anio = isset($_POST['anio']) ? (int)$_POST['anio'] : 0;
        $puntoControlId = isset($_POST['punto_control_id']) ? (int)$_POST['punto_control_id'] : 0;

        $resultado = ContextoService::actualizar($anio, $puntoControlId);
        $this->json($resultado, !empty($resultado['success']) ? 200 : 422);
    }
}
