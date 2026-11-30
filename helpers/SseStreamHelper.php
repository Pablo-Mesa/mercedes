<?php

class SseStreamHelper
{
    public static function iniciarCabeceras(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        set_time_limit(35);
    }

    public static function ejecutarBucle(
        int $ultimoId,
        string $evento,
        callable $consultaCallback,
        int $duracionMaxima = 25,
        ?callable $huellaCallback = null
    ): void {
        $inicio = time();
        $huellaAnterior = $huellaCallback ? $huellaCallback() : null;

        while ((time() - $inicio) < $duracionMaxima) {
            if (connection_aborted()) {
                break;
            }

            $registros = $consultaCallback($ultimoId);
            $huboActividad = false;

            if (!empty($registros)) {
                foreach ($registros as $item) {
                    $ultimoId = (int) $item['id'];
                    echo "id: {$ultimoId}\n";
                    echo "event: {$evento}\n";
                    echo "data: " . json_encode($item, JSON_UNESCAPED_UNICODE) . "\n\n";
                }
                unset($registros);
                $huboActividad = true;
                if ($huellaCallback) {
                    $huellaAnterior = $huellaCallback();
                }
            } elseif ($huellaCallback) {
                $huellaActual = $huellaCallback();
                if ($huellaActual !== $huellaAnterior) {
                    $huellaAnterior = $huellaActual;
                    echo "event: estado_produccion_actualizado\n";
                    echo "data: " . json_encode(['huella' => $huellaActual], JSON_UNESCAPED_UNICODE) . "\n\n";
                    $huboActividad = true;
                }
            }

            if (!$huboActividad) {
                echo ": ping\n\n";
            }

            flush();
            sleep(2);
        }
    }

}
