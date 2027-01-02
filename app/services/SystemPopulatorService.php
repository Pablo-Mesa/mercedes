<?php
declare(strict_types=1);

class SystemPopulatorService
{
    public const DEFAULT_RIDER_PASSWORD = 'Solver1234*';

    private PDO $db;
    private ProduccionService $produccionService;

    public function __construct(PDO $db, ProduccionService $produccionService)
    {
        $this->db = $db;
        $this->produccionService = $produccionService;
    }

    /**
     * Ejecuta el poblado integral en cascada:
     * Punto de Control -> Empresas -> Turnos -> Tarifas -> Riders Activos -> Llegadas -> Producción.
     */
    public function poblarSistemaCompleto(
        string $fecha,
        int $usuarioId,
        int $cantidadRiders = 4,
        bool $incluirProduccion = true
    ): array {
        $this->validarFecha($fecha);
        $cantidadRiders = max(1, min(20, $cantidadRiders));

        $this->db->beginTransaction();

        try {
            $sufijo = date('His') . '_' . random_int(10, 99);

            // 1. Punto de control
            $puntoControl = $this->crearPuntoControl($sufijo);
            $puntoId = $puntoControl['id'];

            // 2. Empresas (grupos) vinculadas al punto de control
            $grupos = $this->crearEmpresas($puntoId, $sufijo);

            // 3. Turnos y 4. Tarifas para cada empresa
            $turnosCreados = 0;
            $tarifariosCreados = 0;
            $detallesTarifaCreados = 0;

            foreach ($grupos as $grupo) {
                $turnosCreados += $this->crearTurnosParaGrupo($grupo['id'], $grupo['nombre']);
                $resTarifa = $this->crearTarifarioParaGrupo($grupo['id'], $grupo['nombre'], $sufijo);
                $tarifariosCreados += $resTarifa['encabezados'];
                $detallesTarifaCreados += $resTarifa['detalles'];
            }

            // 5. Riders activos y vinculación en rider_grupo
            $grupoIds = array_column($grupos, 'id');
            $riders = $this->crearRidersActivos($grupoIds, $cantidadRiders, $sufijo);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // 6. Llegadas (asistencias tipo 'entrada') para la fecha indicada
        $asistenciasCreadas = $this->poblarLlegadas($fecha, null, $puntoId);

        // 7. Producción (reutilizando exactamente ProduccionService::poblarProduccion)
        $resProduccion = ['riders_procesados' => 0, 'registros_creados' => 0];
        if ($incluirProduccion) {
            $resProduccion = $this->produccionService->poblarProduccion(
                $fecha,
                $usuarioId,
                null,
                $puntoId
            );
        }

        return [
            'modo'                => 'completo',
            'punto_control'       => $puntoControl,
            'puntos_creados'      => 1,
            'grupos_creados'      => count($grupos),
            'turnos_creados'      => $turnosCreados,
            'tarifarios_creados'  => $tarifariosCreados,
            'detalles_tarifa'     => $detallesTarifaCreados,
            'riders_creados'      => count($riders),
            'riders_lista'        => $riders,
            'password_riders'     => self::DEFAULT_RIDER_PASSWORD,
            'asistencias_creadas' => $asistenciasCreadas,
            'riders_procesados'   => $resProduccion['riders_procesados'],
            'registros_creados'   => $resProduccion['registros_creados'],
        ];
    }

    /**
     * Agrega estructura operativa (Empresas, Turnos y Tarifas) dentro de un Punto de Control existente.
     */
    public function poblarEstructuraEnPuntoControl(int $puntoControlId): array
    {
        $punto = $this->obtenerPuntoControl($puntoControlId);
        if ($punto === null) {
            throw new DomainException('Selecciona un Punto de Control activo válido antes de generar estructura.');
        }

        $this->db->beginTransaction();

        try {
            $sufijo = date('His') . '_' . random_int(10, 99);
            $grupos = $this->crearEmpresas((int) $punto['id'], $sufijo);

            $turnosCreados = 0;
            $tarifariosCreados = 0;
            $detallesTarifaCreados = 0;

            foreach ($grupos as $grupo) {
                $turnosCreados += $this->crearTurnosParaGrupo($grupo['id'], $grupo['nombre']);
                $resTarifa = $this->crearTarifarioParaGrupo($grupo['id'], $grupo['nombre'], $sufijo);
                $tarifariosCreados += $resTarifa['encabezados'];
                $detallesTarifaCreados += $resTarifa['detalles'];
            }

            $this->db->commit();

            return [
                'modo'               => 'estructura',
                'punto_control'      => $punto,
                'grupos_creados'     => count($grupos),
                'turnos_creados'     => $turnosCreados,
                'tarifarios_creados' => $tarifariosCreados,
                'detalles_tarifa'    => $detallesTarifaCreados,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    /**
     * Crea y activa riders (role_id = 3, is_active = 1) asignándolos a las empresas activas del Punto de Control.
     */
    public function poblarRidersEnPuntoControl(int $puntoControlId, int $cantidad = 3): array
    {
        $punto = $this->obtenerPuntoControl($puntoControlId);
        if ($punto === null) {
            throw new DomainException('Selecciona un Punto de Control activo válido.');
        }

        $stmt = $this->db->prepare(
            'SELECT id_grupo FROM grupos WHERE id_punto_control = :punto_id AND activo = 1'
        );
        $stmt->execute([':punto_id' => $puntoControlId]);
        $grupoIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        if ($grupoIds === []) {
            throw new DomainException('El Punto de Control activo no tiene empresas activas. Crea empresas primero.');
        }

        $cantidad = max(1, min(20, $cantidad));
        $this->db->beginTransaction();

        try {
            $sufijo = date('His') . '_' . random_int(10, 99);
            $riders = $this->crearRidersActivos($grupoIds, $cantidad, $sufijo);
            $this->db->commit();

            return [
                'modo'            => 'riders',
                'punto_control'   => $punto,
                'riders_creados'  => count($riders),
                'riders_lista'    => $riders,
                'password_riders' => self::DEFAULT_RIDER_PASSWORD,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Registra llegadas (asistencias tipo = 'entrada') para los riders y turnos activos en la fecha indicada.
     * Es idempotente gracias a INSERT IGNORE sobre uq_asistencia_rider_grupo_turno_fecha_tipo.
     */
    public function poblarLlegadas(string $fecha, ?int $grupoId = null, ?int $puntoControlId = null): int
    {
        $this->validarFecha($fecha);

        $sql = "
            SELECT DISTINCT
                u.id AS rider_id,
                g.id_grupo AS grupo_id,
                g.id_punto_control AS punto_control_id,
                pc.latitud,
                pc.longitud,
                t.id AS turno_id,
                t.hora_inicio,
                COALESCE(t.minutos_anticipacion, 15) AS minutos_anticipacion
            FROM usuarios u
            INNER JOIN rider_grupo rg ON rg.rider_id = u.id
            INNER JOIN grupos g ON g.id_grupo = rg.grupo_id AND g.activo = 1
            INNER JOIN turnos t ON t.id_grupo = g.id_grupo AND t.is_active = 1
            LEFT JOIN punto_control pc ON pc.id = g.id_punto_control
            WHERE u.role_id = 3
              AND u.is_active = 1
        ";

        $params = [];
        if ($grupoId !== null && $grupoId > 0) {
            $sql .= ' AND g.id_grupo = :grupo_id';
            $params[':grupo_id'] = $grupoId;
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= ' AND g.id_punto_control = :punto_control_id';
            $params[':punto_control_id'] = $puntoControlId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $combinaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($combinaciones === []) {
            throw new DomainException('No se encontraron riders con empresas y turnos activos para registrar llegadas.');
        }

        $insert = $this->db->prepare("
            INSERT IGNORE INTO asistencias (
                rider_id, grupo_id, turno_id, fecha, hora, tipo,
                dispositivo, ip_registro, lat, lon, punto_control_id, observaciones
            ) VALUES (
                :rider_id, :grupo_id, :turno_id, :fecha, :hora, 'entrada',
                'seed-machine', '127.0.0.1', :lat, :lon, :punto_control_id, :observaciones
            )
        ");

        $creadas = 0;
        foreach ($combinaciones as $row) {
            $baseHora = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fecha . ' ' . $row['hora_inicio'])
                ?: DateTimeImmutable::createFromFormat('Y-m-d H:i', $fecha . ' ' . substr((string) $row['hora_inicio'], 0, 5));

            $offsetMinutos = random_int(-10, 5);
            $horaLlegada = $baseHora
                ? $baseHora->modify(($offsetMinutos >= 0 ? '+' : '') . $offsetMinutos . ' minutes')->format('H:i:s')
                : '08:00:00';

            $insert->execute([
                ':rider_id'         => (int) $row['rider_id'],
                ':grupo_id'         => (int) $row['grupo_id'],
                ':turno_id'         => (int) $row['turno_id'],
                ':fecha'            => $fecha,
                ':hora'             => $horaLlegada,
                ':lat'              => $row['latitud'] ?? -25.2864600,
                ':lon'              => $row['longitud'] ?? -57.6470000,
                ':punto_control_id' => $row['punto_control_id'] !== null ? (int) $row['punto_control_id'] : null,
                ':observaciones'    => 'Llegada generada por Máquina Pobladora',
            ]);

            if ($insert->rowCount() > 0) {
                $creadas++;
            }
        }

        return $creadas;
    }
    private function crearPuntoControl(string $sufijo): array
    {
        $zonas = [
            ['titulo' => 'Base Centro ' . $sufijo, 'barrio' => 'Centro', 'direccion' => 'Av. Mariscal López y Brasil', 'lat' => -25.2864600, 'lon' => -57.6359100],
            ['titulo' => 'Base Villa Morra ' . $sufijo, 'barrio' => 'Villa Morra', 'direccion' => 'Av. España y San Martín', 'lat' => -25.2948200, 'lon' => -57.5812400],
            ['titulo' => 'Base Carmelitas ' . $sufijo, 'barrio' => 'Las Carmelitas', 'direccion' => 'Av. Santa Teresa y Aviadores', 'lat' => -25.2821500, 'lon' => -57.5689300],
        ];
        $elegida = $zonas[array_rand($zonas)];

        $stmt = $this->db->prepare("
            INSERT INTO punto_control (titulo, barrio, direccion, contacto, latitud, longitud, radio_metros, activo)
            VALUES (:titulo, :barrio, :direccion, :contacto, :latitud, :longitud, 300, 1)
        ");
        $stmt->execute([
            ':titulo'    => $elegida['titulo'],
            ':barrio'    => $elegida['barrio'],
            ':direccion' => $elegida['direccion'],
            ':contacto'  => '0981-' . random_int(100000, 999999),
            ':latitud'   => $elegida['lat'],
            ':longitud'  => $elegida['lon'],
        ]);

        return [
            'id'     => (int) $this->db->lastInsertId(),
            'titulo' => $elegida['titulo'],
        ];
    }

    private function crearEmpresas(int $puntoControlId, string $sufijo): array
    {
        $plantillas = [
            ['nombre' => 'Burger Express ' . $sufijo, 'desc' => 'Cadena gastronómica rápida'],
            ['nombre' => 'FarmaPlus ' . $sufijo, 'desc' => 'Entregas de farmacia y bienestar'],
        ];

        $stmt = $this->db->prepare("
            INSERT INTO grupos (id_punto_control, nombre, descripcion, icono, activo)
            VALUES (:punto_id, :nombre, :descripcion, 'default.png', 1)
        ");

        $creadas = [];
        foreach ($plantillas as $p) {
            $stmt->execute([
                ':punto_id'    => $puntoControlId,
                ':nombre'      => $p['nombre'],
                ':descripcion' => $p['desc'],
            ]);
            $creadas[] = [
                'id'     => (int) $this->db->lastInsertId(),
                'nombre' => $p['nombre'],
            ];
        }

        return $creadas;
    }

    private function crearTurnosParaGrupo(int $grupoId, string $nombreGrupo): int
    {
        $turnosBase = [
            ['turno' => 'Mañana (' . $nombreGrupo . ')', 'inicio' => '08:00:00', 'fin' => '14:00:00', 'ant' => 15],
            ['turno' => 'Tarde (' . $nombreGrupo . ')',  'inicio' => '14:00:00', 'fin' => '20:00:00', 'ant' => 15],
            ['turno' => 'Noche (' . $nombreGrupo . ')',  'inicio' => '20:00:00', 'fin' => '23:59:00', 'ant' => 15],
        ];

        $stmt = $this->db->prepare("
            INSERT INTO turnos (turno, hora_inicio, minutos_anticipacion, hora_fin, url_icono, id_grupo, is_active)
            VALUES (:turno, :inicio, :ant, :fin, 'default.png', :grupo_id, 1)
        ");

        $count = 0;
        foreach ($turnosBase as $t) {
            $stmt->execute([
                ':turno'    => mb_substr($t['turno'], 0, 20),
                ':inicio'   => $t['inicio'],
                ':ant'      => $t['ant'],
                ':fin'      => $t['fin'],
                ':grupo_id' => $grupoId,
            ]);
            $count++;
        }

        return $count;
    }

    private function crearTarifarioParaGrupo(int $grupoId, string $nombreGrupo, string $sufijo): array
    {
        $stmtEnc = $this->db->prepare("
            INSERT INTO encabezado_tarifa (titulo, is_active)
            VALUES (:titulo, 1)
        ");
        $stmtEnc->execute([
            ':titulo' => mb_substr('Tarifario ' . $nombreGrupo . ' ' . $sufijo, 0, 100),
        ]);
        $encabezadoId = (int) $this->db->lastInsertId();

        $rangos = [
            ['desde' => 0,  'hasta' => 4,  'costo' => 10000],
            ['desde' => 4,  'hasta' => 8,  'costo' => 15000],
            ['desde' => 8,  'hasta' => 12, 'costo' => 20000],
            ['desde' => 12, 'hasta' => 16, 'costo' => 25000],
        ];

        $stmtDet = $this->db->prepare("
            INSERT INTO detalles_tarifas (id_encabezado_tarifa, desde, hasta, costo, disponible)
            VALUES (:enc_id, :desde, :hasta, :costo, 1)
        ");

        $detallesCount = 0;
        foreach ($rangos as $r) {
            $stmtDet->execute([
                ':enc_id' => $encabezadoId,
                ':desde'  => $r['desde'],
                ':hasta'  => $r['hasta'],
                ':costo'  => $r['costo'],
            ]);
            $detallesCount++;
        }

        $stmtLink = $this->db->prepare("
            INSERT INTO grupo_encabezado_tarifa (id_grupo, id_encabezado_tarifa)
            VALUES (:grupo_id, :enc_id)
        ");
        $stmtLink->execute([
            ':grupo_id' => $grupoId,
            ':enc_id'   => $encabezadoId,
        ]);

        return ['encabezados' => 1, 'detalles' => $detallesCount];
    }

    private function crearRidersActivos(array $grupoIds, int $cantidad, string $sufijo): array
    {
        $nombres = ['Carlos', 'Mateo', 'Lucas', 'Diego', 'Sofía', 'Camila', 'Valentina', 'Sebastián', 'Nicolás', 'Martín'];
        $apellidos = ['Benítez', 'Gómez', 'Villalba', 'Rojas', 'Duarte', 'Acosta', 'Giménez', 'Cáceres', 'Ortiz', 'Paredes'];

        $passwordHash = password_hash(self::DEFAULT_RIDER_PASSWORD, PASSWORD_DEFAULT);

        $stmtUser = $this->db->prepare("
            INSERT INTO usuarios (
                name, email, password, phone, foto_perfil, role_id,
                is_active, documento_tipo, documento_numero, activated_at
            ) VALUES (
                :name, :email, :password, :phone, 'default.png', 3,
                1, 'CI', :doc, NOW()
            )
        ");

        $stmtRiderGrupo = $this->db->prepare("
            INSERT INTO rider_grupo (rider_id, grupo_id)
            VALUES (:rider_id, :grupo_id)
        ");

        $creados = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $nombreCompleto = $nombres[array_rand($nombres)] . ' ' . $apellidos[array_rand($apellidos)];
            $email = sprintf('rider.%s.%d@solver.test', $sufijo, $i);
            $ci = (string) random_int(3200000, 6900000);

            $stmtUser->execute([
                ':name'     => $nombreCompleto,
                ':email'    => $email,
                ':password' => $passwordHash,
                ':phone'    => '098' . random_int(1000000, 9999999),
                ':doc'      => $ci,
            ]);

            $riderId = (int) $this->db->lastInsertId();

            foreach ($grupoIds as $gId) {
                $stmtRiderGrupo->execute([
                    ':rider_id' => $riderId,
                    ':grupo_id' => (int) $gId,
                ]);
            }

            $creados[] = [
                'id'     => $riderId,
                'nombre' => $nombreCompleto,
                'email'  => $email,
                'ci'     => $ci,
            ];
        }

        return $creados;
    }

    private function obtenerPuntoControl(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id, titulo FROM punto_control WHERE id = :id AND activo = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function validarFecha(string $fecha): void
    {
        $fechaBase = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();
        if (
            $fechaBase === false ||
            ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0)) ||
            $fechaBase->format('Y-m-d') !== $fecha
        ) {
            throw new DomainException('Selecciona una fecha válida (YYYY-MM-DD).');
        }
    }
}
