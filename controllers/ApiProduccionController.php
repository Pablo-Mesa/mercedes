<?php

class ApiProduccionController
{
    public function index(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET');
            http_response_code(405);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Método no permitido.'
            ]);
            return;
        }

        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

        if (
            !is_string($authorization) ||
            !preg_match('/\ABearer ([a-f0-9]{64})\z/iD', $authorization, $coincidencias)
        ) {
            http_response_code(401);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Token de autenticación no válido.'
            ]);
            return;
        }

        try {
            $apiToken = new ApiToken();
            $usuario = $apiToken->verificar($coincidencias[1]);

            if ($usuario === false) {
                http_response_code(401);

                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'Sesión inválida o expirada.'
                ]);
                return;
            }

            $zonaHoraria = new DateTimeZone('America/Asuncion');
            $fechaActual = (new DateTimeImmutable('now', $zonaHoraria))
                ->format('Y-m-d');

            $fecha = $_GET['fecha'] ?? $fechaActual;
            $empresa = $_GET['empresa'] ?? null;
            if($empresa === ''){ 
                $empresa = null;
            }

            if (
                !is_string($fecha) ||
                !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $fecha)
            ) {
                http_response_code(400);

                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'Formato de fecha inválido. Utiliza YYYY-MM-DD.'
                ]);
                return;
            }

            $fechaObjeto = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fecha,
                $zonaHoraria
            );

            if (
                $fechaObjeto === false ||
                $fechaObjeto->format('Y-m-d') !== $fecha
            ) {
                http_response_code(400);

                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'Fecha inválida.'
                ]);
                return;
            }

            // Verificar que la herramienta Cuaderno esté habilitada.
            $settings = new SettingsModel();

            if (!$settings->getBoolean('tool_cuaderno_enabled')) {
                http_response_code(403);

                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'El Cuaderno está desactivado.'
                ]);
                return;
            }

            // El Rider se identifica exclusivamente mediante su token.
            $riderId = (int) $usuario['id'];

            $produccionModel = new ProduccionModel();

            $producciones = $produccionModel->getProduccionPorRider(
                $riderId,
                $empresa,
                $fecha
            );

            $resumenGrupos = $produccionModel->getResumenPorGrupo(
                $riderId,
                $fecha,
                $empresa
            );

            http_response_code(200);

            echo json_encode([
                'ok' => true,
                'fecha' => $fecha,
                'producciones' => $producciones,
                'resumen_grupos' => $resumenGrupos
            ], JSON_INVALID_UTF8_SUBSTITUTE);

        } catch (Throwable $e) {
            error_log('[Solver API Producciones] ' . $e->getMessage());

            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Ocurrió un error interno.'
            ]);
        }
    }

    public function stream(): void
    {
        require_once __DIR__ . '/../helpers/SseStreamHelper.php';

        // EventSource nativo no envía headers personalizados, permitimos ?token= o Bearer
        $token = $_GET['token'] ?? '';
        if ($token === '') {
            $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (is_string($auth) && preg_match('/\ABearer ([a-f0-9]{64})\z/iD', $auth, $m)) {
                $token = $m[1];
            }
        }

        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/iD', $token)) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'mensaje' => 'Token no válido.']);
            return;
        }

        $apiToken = new ApiToken();
        $usuario = $apiToken->verificar($token);

        if ($usuario === false) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida o expirada.']);
            return;
        }

        $settings = new SettingsModel();
        if (!$settings->getBoolean('tool_cuaderno_enabled')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'mensaje' => 'El Cuaderno está desactivado.']);
            return;
        }

        $zonaHoraria = new DateTimeZone('America/Asuncion');
        $fecha = $_GET['fecha'] ?? (new DateTimeImmutable('now', $zonaHoraria))->format('Y-m-d');
        $empresa = (isset($_GET['empresa']) && $_GET['empresa'] !== '') ? (int) $_GET['empresa'] : null;
        $riderId = (int) $usuario['id'];

        $ultimoId = isset($_SERVER['HTTP_LAST_EVENT_ID'])
            ? (int) $_SERVER['HTTP_LAST_EVENT_ID']
            : (int) ($_GET['ultimo_id'] ?? 0);

        // En controllers/ApiProduccionController.php dentro de stream():
        $produccionModel = new ProduccionModel();

        SseStreamHelper::iniciarCabeceras();
        SseStreamHelper::ejecutarBucle($ultimoId, 'nueva_produccion', function ($idActual) use ($produccionModel, $fecha, $empresa, $riderId) {
            $nuevos = $produccionModel->getNuevasProduccionesSSE($idActual, $fecha, $empresa, $riderId);
            // Normalizar claves para que coincidan con el endpoint GET /api/producciones
            return array_map(function ($row) {
                return [
                    'id'               => (int) $row['id'],
                    'fecha_creacion'   => $row['fecha_creacion'],
                    'hora'             => $row['hora_formateada'],
                    'id_grupo'         => (int) $row['id_grupo'],
                    'empresa'          => $row['grupo_nombre'],
                    'grupo_icono'      => $row['grupo_icono'],
                    'turno'            => $row['turno_nombre'],
                    'accion'           => $row['accion_nombre'],
                    'accion_codigo'    => $row['accion_codigo'],
                    'tarifa'           => (int) $row['tarifa'],
                    'total_factura'    => $row['total_factura'] !== null ? (int) $row['total_factura'] : null,
                    'vuelto'           => $row['vuelto'] !== null ? (int) $row['vuelto'] : null,
                    'rendicion'        => (int) $row['rendicion'],
                    'requiere_factura' => (int) $row['requiere_factura'],
                ];
            }, $nuevos);
        });
        
        exit;
    }

}