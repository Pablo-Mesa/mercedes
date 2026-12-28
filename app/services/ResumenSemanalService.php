<?php

require_once __DIR__ . '/../../models/ProduccionModel.php';

class ResumenSemanalService
{
    public const PORCENTAJE_COMISION = 0.20;

    private ProduccionModel $produccionModel;

    public function __construct(ProduccionModel $produccionModel)
    {
        $this->produccionModel = $produccionModel;
    }

    /**
     * Resuelve el rango exacto de Lunes a Domingo a partir de una semana ISO (YYYY-Www),
     * una fecha (YYYY-MM-DD) o el ejercicio activo del topbar.
     */
    public function resolverRangoSemana(
        ?string $semanaIso = null,
        ?string $fechaReferencia = null,
        ?int $anioActivo = null
    ): array {
        $zonaHoraria = new DateTimeZone('America/Asuncion');
        $hoy = new DateTimeImmutable('now', $zonaHoraria);
        $anioActual = (int) $hoy->format('Y');
        $anioContexto = ($anioActivo !== null && $anioActivo > 2000) ? $anioActivo : $anioActual;
        $lunes = null;

        if ($semanaIso !== null && preg_match('/^(\d{4})-W(0[1-9]|[1-4]\d|5[0-3])$/', trim($semanaIso), $m)) {
            $anio = (int) $m[1];
            $semana = (int) $m[2];
            $lunes = $hoy->setISODate($anio, $semana, 1);
        } elseif ($fechaReferencia !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($fechaReferencia))) {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaReferencia), $zonaHoraria);
            if ($fecha !== false && $fecha->format('Y-m-d') === trim($fechaReferencia)) {
                $lunes = $fecha->modify('monday this week');
            }
        }

        if ($lunes === null) {
            if ($anioContexto === $anioActual) {
                $lunes = $hoy->modify('monday this week');
            } else {
                $lunes = $hoy->setISODate($anioContexto, 1, 1);
            }
        }

        $domingo = $lunes->modify('+6 days');
        $anioIso = (int) $lunes->format('o');
        $ultimaSemanaAnio = (new DateTimeImmutable(sprintf('%04d-12-28', $anioIso), $zonaHoraria))->format('W');

        return [
            'anio_iso'         => $anioIso,
            'semana_iso'       => $lunes->format('o-\WW'),
            'min_semana_iso'   => sprintf('%04d-W01', $anioIso),
            'max_semana_iso'   => sprintf('%04d-W%s', $anioIso, $ultimaSemanaAnio),
            'fecha_inicio'     => $lunes->format('Y-m-d'),
            'fecha_fin'        => $domingo->format('Y-m-d'),
            'inicio_legible'   => $lunes->format('d/m/Y'),
            'fin_legible'      => $domingo->format('d/m/Y'),
            'semana_anterior'  => $lunes->modify('-7 days')->format('Y-m-d'),
            'semana_siguiente' => $lunes->modify('+7 days')->format('Y-m-d'),
        ];
    }

    /**
     * Postura 1: Resumen semanal de facturación por Grupo/Empresa.
     */
    public function obtenerResumenEmpresas(
        string $fechaInicio,
        string $fechaFin,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $filas = $this->produccionModel->getResumenSemanalPorGrupo(
            $fechaInicio,
            $fechaFin,
            $grupoId,
            $puntoControlId
        );

        $totales = [
            'empresas'  => count($filas),
            'servicios' => 0,
            'lunes'     => 0,
            'martes'    => 0,
            'miercoles' => 0,
            'jueves'    => 0,
            'viernes'   => 0,
            'sabado'    => 0,
            'domingo'   => 0,
            'monto'     => 0.0,
        ];

        foreach ($filas as &$fila) {
            $fila['id_grupo']        = (int) $fila['id_grupo'];
            $fila['riders_activos']  = (int) $fila['riders_activos'];
            $fila['total_servicios'] = (int) $fila['total_servicios'];
            $fila['lunes']           = (int) $fila['lunes'];
            $fila['martes']          = (int) $fila['martes'];
            $fila['miercoles']       = (int) $fila['miercoles'];
            $fila['jueves']          = (int) $fila['jueves'];
            $fila['viernes']         = (int) $fila['viernes'];
            $fila['sabado']          = (int) $fila['sabado'];
            $fila['domingo']         = (int) $fila['domingo'];
            $fila['total_abonar']    = (float) $fila['total_abonar'];

            $totales['servicios'] += $fila['total_servicios'];
            $totales['lunes']     += $fila['lunes'];
            $totales['martes']    += $fila['martes'];
            $totales['miercoles'] += $fila['miercoles'];
            $totales['jueves']    += $fila['jueves'];
            $totales['viernes']   += $fila['viernes'];
            $totales['sabado']    += $fila['sabado'];
            $totales['domingo']   += $fila['domingo'];
            $totales['monto']     += $fila['total_abonar'];
        }
        unset($fila);

        return [
            'empresas' => $filas,
            'totales'  => $totales,
        ];
    }

    /**
     * Postura 2: Liquidación semanal a Riders desglosada por Grupo/Empresa y por día (-20%).
     */
    public function obtenerLiquidacionRiders(
        string $fechaInicio,
        string $fechaFin,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $filas = $this->produccionModel->getResumenSemanalPorRider(
            $fechaInicio,
            $fechaFin,
            $grupoId,
            $puntoControlId
        );

        $zonaHoraria = new DateTimeZone('America/Asuncion');
        $lunesBase   = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio, $zonaHoraria);

        $mapaDias = [
            ['clave' => 'lun', 'nombre' => 'Lunes',     'offset' => 0],
            ['clave' => 'mar', 'nombre' => 'Martes',    'offset' => 1],
            ['clave' => 'mie', 'nombre' => 'Miércoles', 'offset' => 2],
            ['clave' => 'jue', 'nombre' => 'Jueves',    'offset' => 3],
            ['clave' => 'vie', 'nombre' => 'Viernes',   'offset' => 4],
            ['clave' => 'sab', 'nombre' => 'Sábado',    'offset' => 5],
            ['clave' => 'dom', 'nombre' => 'Domingo',   'offset' => 6],
        ];

        $crearDiasVacios = static function () use ($mapaDias, $lunesBase): array {
            $dias = [];
            foreach ($mapaDias as $d) {
                $dtDia = $lunesBase ? $lunesBase->modify('+' . $d['offset'] . ' days') : null;
                $dias[$d['clave']] = [
                    'dia'       => $d['nombre'],
                    'fecha'     => $dtDia ? $dtDia->format('d/m') : '',
                    'fecha_iso' => $dtDia ? $dtDia->format('Y-m-d') : '',
                    'servicios' => 0,
                    'bruto'     => 0.0,
                    'descuento' => 0.0,
                    'neto'      => 0.0,
                ];
            }
            return $dias;
        };

        $riders = [];
        $totales = [
            'riders'          => 0,
            'servicios'       => 0,
            'total_bruto'     => 0.0,
            'total_descuento' => 0.0,
            'total_neto'      => 0.0,
        ];

        foreach ($filas as $fila) {
            $riderId = (int) $fila['rider_id'];

            if (!isset($riders[$riderId])) {
                $riders[$riderId] = [
                    'rider_id'        => $riderId,
                    'rider_nombre'    => $fila['rider_nombre'],
                    'rider_foto'      => $fila['rider_foto'],
                    'empresas'        => [],
                    'dias_totales'    => $crearDiasVacios(),
                    'total_servicios' => 0,
                    'total_bruto'     => 0.0,
                    'total_descuento' => 0.0,
                    'total_neto'      => 0.0,
                ];
            }

            $servicios = (int) $fila['total_servicios'];
            $bruto     = (float) $fila['total_bruto'];
            $descuento = round($bruto * self::PORCENTAJE_COMISION, 0);
            $neto      = $bruto - $descuento;

            $diasEmpresa = $crearDiasVacios();
            foreach ($mapaDias as $d) {
                $c        = $d['clave'];
                $dServ    = (int) ($fila[$c . '_serv'] ?? 0);
                $dBruto   = (float) ($fila[$c . '_bruto'] ?? 0);
                $dDesc    = round($dBruto * self::PORCENTAJE_COMISION, 0);
                $dNeto    = $dBruto - $dDesc;

                $diasEmpresa[$c]['servicios'] = $dServ;
                $diasEmpresa[$c]['bruto']     = $dBruto;
                $diasEmpresa[$c]['descuento'] = $dDesc;
                $diasEmpresa[$c]['neto']      = $dNeto;

                $riders[$riderId]['dias_totales'][$c]['servicios'] += $dServ;
                $riders[$riderId]['dias_totales'][$c]['bruto']     += $dBruto;
                $riders[$riderId]['dias_totales'][$c]['descuento'] += $dDesc;
                $riders[$riderId]['dias_totales'][$c]['neto']      += $dNeto;
            }

            $riders[$riderId]['empresas'][] = [
                'id_grupo'     => (int) $fila['id_grupo'],
                'grupo_nombre' => $fila['grupo_nombre'],
                'grupo_icono'  => $fila['grupo_icono'],
                'servicios'    => $servicios,
                'bruto'        => $bruto,
                'descuento'    => $descuento,
                'neto'         => $neto,
                'dias'         => array_values($diasEmpresa),
            ];

            $riders[$riderId]['total_servicios'] += $servicios;
            $riders[$riderId]['total_bruto']     += $bruto;
            $riders[$riderId]['total_descuento'] += $descuento;
            $riders[$riderId]['total_neto']      += $neto;

            $totales['servicios']       += $servicios;
            $totales['total_bruto']     += $bruto;
            $totales['total_descuento'] += $descuento;
            $totales['total_neto']      += $neto;
        }

        foreach ($riders as &$r) {
            $r['dias_totales'] = array_values($r['dias_totales']);
        }
        unset($r);

        $totales['riders'] = count($riders);

        return [
            'riders'              => array_values($riders),
            'totales'             => $totales,
            'porcentaje_comision' => (int) (self::PORCENTAJE_COMISION * 100),
        ];
    }

    /**
     * Nivel 2: Detalle puntual de los servicios realizados por un rider en un día específico.
     */
    public function obtenerDetalleServiciosDia(
        int $riderId,
        string $fecha,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $filas = $this->produccionModel->getDetalleServiciosRiderPorFecha(
            $riderId,
            $fecha,
            $grupoId,
            $puntoControlId
        );

        $servicios = [];
        $totales = [
            'cantidad'  => 0,
            'factura'   => 0.0,
            'bruto'     => 0.0,
            'descuento' => 0.0,
            'neto'      => 0.0,
        ];

        foreach ($filas as $f) {
            $bruto     = (float) $f['tarifa_bruta'];
            $descuento = round($bruto * self::PORCENTAJE_COMISION, 0);
            $neto      = $bruto - $descuento;
            $factura   = (float) $f['total_factura'];

            $servicios[] = [
                'id'            => (int) $f['id'],
                'hora'          => $f['hora'],
                'grupo_nombre'  => $f['grupo_nombre'],
                'turno_nombre'  => $f['turno_nombre'],
                'accion_codigo' => $f['accion_codigo'],
                'accion_nombre' => $f['accion_nombre'],
                'total_factura' => $factura,
                'vuelto'        => (float) $f['vuelto'],
                'rendicion'     => (int) $f['rendicion'],
                'bruto'         => $bruto,
                'descuento'     => $descuento,
                'neto'          => $neto,
            ];

            $totales['cantidad']++;
            $totales['factura']   += $factura;
            $totales['bruto']     += $bruto;
            $totales['descuento'] += $descuento;
            $totales['neto']      += $neto;
        }

        return [
            'servicios' => $servicios,
            'totales'   => $totales,
        ];
    }
}
