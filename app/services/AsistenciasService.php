<?php

require_once __DIR__ . '/../repositories/AsistenciasRepository.php';
require_once __DIR__ . '/../../helpers/TurnoHelper.php';
require_once __DIR__ . '/../../models/PuntoControlModel.php';

class AsistenciasService
{
    private AsistenciasRepository $repository;

    public function __construct(AsistenciasRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Evalúa si un turno está dentro de su ventana de marcación de entrada
     * considerando los minutos de anticipación y el cruce de medianoche.
     *
     * @return array{dentro_horario: bool, fecha_jornada: string, hora_habilitada: string, mensaje_error: string}
     */
    public function evaluarVentanaTurno(array $turno, DateTimeImmutable $ahora): array
    {
        $fechaHoy  = $ahora->format('Y-m-d');
        $fechaAyer = $ahora->modify('-1 day')->format('Y-m-d');

        $horaInicio = $turno['hora_inicio'];
        $horaFin    = $turno['hora_fin'];
        $minutosAnt = (int)($turno['minutos_anticipacion'] ?? 15);

        // Si inicio y fin son iguales, la configuración del turno es ambigua
        if ($horaFin !== null && $horaFin === $horaInicio) {
            return [
                'dentro_horario'  => false,
                'fecha_jornada'   => $fechaHoy,
                'hora_habilitada' => substr($horaInicio, 0, 5),
                'mensaje_error'   => 'El turno no tiene un rango horario válido configurado.'
            ];
        }

        // Construimos la ventana tomando como base la jornada de HOY
        $inicioHoy = new DateTimeImmutable("$fechaHoy $horaInicio", $ahora->getTimezone());
        $aperturaHoy = $inicioHoy->modify("-{$minutosAnt} minutes");

        if ($horaFin === null) {
            $cierreHoy = new DateTimeImmutable("$fechaHoy 23:59:59", $ahora->getTimezone());
        } else {
            $cierreHoy = new DateTimeImmutable("$fechaHoy $horaFin", $ahora->getTimezone());
            if ($horaFin < $horaInicio) {
                // El turno termina al día siguiente (ej. 23:59 -> 07:00)
                $cierreHoy = $cierreHoy->modify('+1 day');
            }
        }

        // 1. Verificar si corresponde a la jornada que inicia HOY
        if ($ahora >= $aperturaHoy && $ahora <= $cierreHoy) {
            return [
                'dentro_horario'  => true,
                'fecha_jornada'   => $fechaHoy,
                'hora_habilitada' => $aperturaHoy->format('H:i'),
                'mensaje_error'   => ''
            ];
        }

        // 2. Verificar si corresponde a un turno nocturno iniciado AYER (ej. 23:59 ayer -> 07:00 hoy)
        if ($horaFin !== null && $horaFin < $horaInicio) {
            $aperturaAyer = $aperturaHoy->modify('-1 day');
            $cierreAyer   = $cierreHoy->modify('-1 day');

            if ($ahora >= $aperturaAyer && $ahora <= $cierreAyer) {
                return [
                    'dentro_horario'  => true,
                    'fecha_jornada'   => $fechaAyer,
                    'hora_habilitada' => $aperturaAyer->format('H:i'),
                    'mensaje_error'   => ''
                ];
            }
        }

        return [
            'dentro_horario'  => false,
            'fecha_jornada'   => $fechaHoy,
            'hora_habilitada' => $aperturaHoy->format('H:i'),
            'mensaje_error'   => "El turno no está dentro de su horario de marcación (habilitado desde las {$aperturaHoy->format('H:i')})."
        ];
    }

    /**
     * Validar reglas de negocio antes de registrar asistencia
     */
    public function validarMarcacion(array $payload): array
    {
        $errors = [];

        if (empty($payload['rider_id'])) {
            $errors[] = 'Rider inválido.';
        }
        if (empty($payload['grupo_id']) || empty($payload['turno_id'])) {
            $errors[] = 'Grupo o turno inválido.';
        }
        if (!isset($payload['tipo']) || !in_array($payload['tipo'], ['entrada', 'salida'], true)) {
            $errors[] = 'Tipo de marcación inválido.';
            return $errors;
        }

        $turno = $this->repository->getTurnoById((int)$payload['turno_id']);
        if (!$turno || (int)($turno['is_active'] ?? 1) === 0) {
            $errors[] = 'El turno seleccionado no existe o está inactivo.';
            return $errors;
        }

        $zonaHoraria = new DateTimeZone('America/Asuncion');
        $ahora = new DateTimeImmutable('now', $zonaHoraria);
        $fechaJornada = $payload['fecha'] ?? $ahora->format('Y-m-d');

        if ($payload['tipo'] === 'entrada') {
            $evaluacion = $this->evaluarVentanaTurno($turno, $ahora);
            if (!$evaluacion['dentro_horario']) {
                $errors[] = $evaluacion['mensaje_error'];
            } else {
                $fechaJornada = $evaluacion['fecha_jornada'];
            }
        }

        $puntoControlId = filter_var($payload['punto_control_id'] ?? null, FILTER_VALIDATE_INT);
        $puntoControl = $puntoControlId
            ? $this->repository->getPuntoControlById($puntoControlId)
            : null;

        if (!PuntoControlModel::isConfigured($puntoControl)) {
            $errors[] = 'El Punto de Control no está configurado o no es válido.';
        }

        if ($payload['tipo'] === 'entrada') {
            $latitud = $payload['lat'] ?? null;
            $longitud = $payload['lon'] ?? null;
            if (!is_numeric($latitud) || !is_numeric($longitud)
                || (float)$latitud < -90 || (float)$latitud > 90
                || (float)$longitud < -180 || (float)$longitud > 180) {
                $errors[] = 'No se pudo obtener tu ubicación para validar la entrada.';
            } elseif (PuntoControlModel::isConfigured($puntoControl)) {
                $distancia = $this->calcularDistancia(
                    (float)$latitud,
                    (float)$longitud,
                    (float)$puntoControl['latitud'],
                    (float)$puntoControl['longitud']
                );

                if ($distancia > (int)($puntoControl['radio_metros'] ?? $puntoControl['radio'])) {
                    $errors[] = 'Debes estar dentro del radio permitido del punto de control para marcar entrada.';
                }
            }
        }

        if ($payload['tipo'] === 'salida') {
            $entrada = $this->repository->getEntradaByRiderAndTurno(
                (int)$payload['rider_id'],
                (int)$payload['grupo_id'],
                (int)$payload['turno_id'],
                $fechaJornada
            );

            if (!$entrada) {
                $errors[] = 'No puedes marcar salida sin haber registrado una entrada previa en este turno.';
            }
        }

        // Validar duplicados: solo 1 entrada y 1 salida por turno
        if ($this->repository->existeMarcacionDuplicada(
            (int)$payload['rider_id'],
            (int)$payload['grupo_id'],
            (int)$payload['turno_id'],
            $payload['tipo'],
            $fechaJornada
        )) {
            $errors[] = "Ya existe una marcación de tipo {$payload['tipo']} en este turno.";
        }

        return $errors;
    }

    /**
     * Filtra los turnos activos dentro de la ventana de anticipación y prepara sus estados para la vista Web.
     */
    public function prepararTurnosDisponibles(array $grupos, array $asistencias, DateTimeImmutable $ahora): array
    {
        // Indexar asistencias por grupo_id y turno_id
        $marcacionesIndex = [];
        foreach ($asistencias as $a) {
            $key = $a['grupo_id'] . '_' . $a['turno_id'];
            $marcacionesIndex[$key][$a['tipo']] = $a['hora'];
        }

        foreach ($grupos as &$g) {
            $turnosProcesados = [];

            foreach (($g['turnos'] ?? []) as $t) {
                if ((int)($t['is_active'] ?? 1) === 0) {
                    continue;
                }

                $key     = $g['id_grupo'] . '_' . $t['id'];
                $entrada = $marcacionesIndex[$key]['entrada'] ?? null;
                $salida  = $marcacionesIndex[$key]['salida'] ?? null;

                $evaluacion = $this->evaluarVentanaTurno($t, $ahora);

                // Mostrar el turno si está dentro de su ventana (con anticipación) O si ya tiene una entrada pendiente de salida
                if (!$evaluacion['dentro_horario'] && !$entrada) {
                    continue;
                }

                $t['entrada']         = $entrada;
                $t['salida']          = $salida;
                $t['completado']      = ($entrada !== null && $salida !== null);
                $t['mostrar_entrada'] = ($entrada === null);
                $t['mostrar_salida']  = ($entrada !== null && $salida === null);
                $t['card_class']      = $t['completado']
                    ? 'bg-green-100'
                    : ($entrada ? 'bg-yellow-100' : 'bg-blue-50');

                $turnosProcesados[] = $t;
            }

            $g['turnos'] = $turnosProcesados;
        }
        unset($g);

        return $grupos;
    }

    /**
     * Registrar asistencia en la base de datos
     */
    public function registrar(array $payload): bool
    {
        return $this->repository->insert($payload);
    }

    /**
     * Calcular distancia entre dos coordenadas (Haversine)
     */
    private function calcularDistancia(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radioTierra = 6371000; // metros
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $radioTierra * $c;
    }

    /**
     * Cierra automáticamente las entradas pendientes de días anteriores
     * asignando la hora de fin del turno y dejando constancia en observaciones.
     */
    public function cerrarEntradasPendientesAnteriores(int $riderId, string $fechaActual): void
    {
        $pendientes = $this->repository->getEntradasPendientesAnteriores($riderId, $fechaActual);

        foreach ($pendientes as $pendiente) {
            $horaCierre = !empty($pendiente['hora_fin'])
                ? $pendiente['hora_fin']
                : '23:59:59';

            $payloadSalida = [
                'rider_id'         => (int)$pendiente['rider_id'],
                'grupo_id'         => (int)$pendiente['grupo_id'],
                'turno_id'         => (int)$pendiente['turno_id'],
                'fecha'            => $pendiente['fecha'],
                'hora'             => $horaCierre,
                'tipo'             => 'salida',
                'dispositivo'      => 'sistema',
                'ip_registro'      => null,
                'lat'              => null,
                'lon'              => null,
                'punto_control_id' => null,
                'observaciones'    => 'Salida generada automáticamente por el sistema (no marcada por el rider).'
            ];

            $this->repository->insert($payloadSalida);
        }
    }

}
