<?php
/**
 * models/ProduccionModel.php
 * Manejo de la tabla produccion.
 */
require_once __DIR__ . '/../config/Database.php';

class ProduccionModel {

    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /** 
     * Devuelve todas las producciones con join a rider, tarifa y usuario.
     */
    public function getAll(): array {
        $sql = "SELECT 
                    r.foto_perfil AS rider_foto,
                    r.name AS rider_nombre,
                    COUNT(CASE WHEN p.rendicion = 'pendiente' THEN 1 END) AS rendiciones_pendientes,
                    COUNT(p.id) AS servicios_realizados,
                    SUM(t.costo) AS total_tarifas
                FROM produccion p                
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN usuarios u ON p.id_usuario = u.id
                JOIN turnos tu ON p.id_turno = tu.id
                WHERE DATE(p.fecha_creacion) = CURDATE()
                GROUP BY r.id, r.name, r.foto_perfil
                ORDER BY r.name ASC";
        
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** 
     * Filtra producciones por fecha exacta.
     */
    public function getByFecha(string $fecha): array {
        $sql = "SELECT p.id AS id,
                    p.fecha_creacion AS fecha_creacion,
                    t.costo AS tarifa_detalle,
                    r.name AS rider_nombre,
                    r.foto_perfil AS rider_foto,       
                    u.name AS usuario_nombre,
                    tu.turno AS turno
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3                
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN usuarios u ON p.id_usuario = u.id
                JOIN turnos tu ON p.id_turno = tu.id
                WHERE DATE(p.fecha_creacion) = :fecha
                ORDER BY p.fecha_creacion DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** 
     * Inserta nueva producción.
     */
    public function insert(array $data): bool
    {
        $sql = "INSERT INTO produccion 
                (fecha_creacion, id_usuario, id_rider, id_detalle_tarifa, id_turno, id_grupo, id_accion, total_factura, vuelto) 
                VALUES (:fecha_creacion, :id_usuario, :id_rider, :id_detalle_tarifa, :id_turno, :id_grupo, :id_accion, :total_factura, :vuelto)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'fecha_creacion'   => $data['fecha_creacion'],
            'id_usuario'       => $data['id_usuario'],
            'id_rider'         => $data['id_rider'],
            'id_detalle_tarifa'=> $data['id_detalle_tarifa'],
            'id_turno'         => $data['id_turno'],
            'id_grupo'         => $data['id_grupo'],   // 👈 nuevo campo
            'id_accion'        => $data['id_accion'],
            'total_factura'    => $data['total_factura'],
            'vuelto'           => $data['vuelto']
        ]);
    }

    public function getRidersActivosConGrupos(?int $grupoId = null, ?int $puntoControlId = null): array
    {
        $sql = "
            SELECT u.id AS id_rider, g.id_grupo AS grupo_id
            FROM usuarios u
            LEFT JOIN rider_grupo rg ON rg.rider_id = u.id
            LEFT JOIN grupos g ON g.id_grupo = rg.grupo_id AND g.activo = 1
            WHERE u.role_id = 3
            AND u.is_active = 1
        ";

        $params = [];

        if ($grupoId !== null) {
            $sql .= " AND g.id_grupo = :grupo_id";
            $params[':grupo_id'] = $grupoId;
        }

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params[':punto_control_id'] = $puntoControlId;
        }

        $sql .= " ORDER BY u.id ASC, g.id_grupo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function startTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commitTransaction(): void
    {
        $this->db->commit();
    }

    public function rollbackTransaction(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    /** 
     * Elimina producción por id.
     */
    public function delete(int $id): bool {
        $sql = "DELETE FROM produccion WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /** 
     * Helpers para poblar selects.
     */
    public function getAllRiders(): array{
        $sql = "
            SELECT
                id,
                name
            FROM usuarios
            WHERE role_id = 3
            AND is_active = 1
            ORDER BY name ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getAllTarifas(): array {
        $sql = "SELECT id, costo FROM detalles_tarifas ORDER BY costo ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRendicion(int $id, int $estado): bool {
        $stmt = $this->db->prepare("UPDATE produccion SET rendicion = ? WHERE id = ?");
        return $stmt->execute([$estado, $id]);
    }

    public function getTarifasActivas(): array {
        $sql = "SELECT dt.id, dt.costo
                FROM detalles_tarifas dt
                JOIN encabezado_tarifa et ON dt.id_encabezado_tarifa = et.id_encabezado_tarifa
                WHERE et.is_active = 1 AND dt.disponible = 1
                ORDER BY dt.costo ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAccionesRider(): array {
        $sql = "SELECT id_accion, nombre, codigo, requiere_factura
                FROM acciones_rider
                WHERE activo = 1
                ORDER BY nombre ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAccionById(int $idAccion): ?array {
        $sql = "SELECT id_accion, nombre, codigo, requiere_factura
                FROM acciones_rider
                WHERE id_accion = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idAccion]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    public function getProduccionesFiltradas(
        ?string $fecha = null,
        ?int $turno = null,
        ?int $rider = null,
        ?int $accion = null
    ): array {
        $sql = "SELECT 
                    p.id,
                    p.id_rider,
                    p.id_grupo,
                    p.fecha_creacion,
                    p.total_factura,
                    p.rendicion,
                    r.name AS rider_nombre, 
                    a.nombre AS accion_nombre,
                    CASE p.id_turno 
                        WHEN 1 THEN 'Diurno'
                        WHEN 2 THEN 'Nocturno'
                    END AS turno,
                    t.costo AS tarifa_detalle
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE 1=1";
        $params = [];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }
        if ($turno) {
            $sql .= " AND p.id_turno = :turno";
            $params['turno'] = $turno;
        }
        if ($rider) {
            $sql .= " AND p.id_rider = :rider";
            $params['rider'] = $rider;
        }
        if ($accion) {
            $sql .= " AND p.id_accion = :accion";
            $params['accion'] = $accion;
        }

        // 👇 filtro automático para operaciones
        if ($_SESSION['user_role'] === 'operaciones' && isset($_SESSION['grupo_id'])) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = $_SESSION['grupo_id'];
        }

        $sql .= " ORDER BY p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduccionesResumen(
        ?string $fecha = null,
        ?int $turno = null,
        ?int $rider = null,
        ?int $accion = null
    ): array {
            
        $sql = "SELECT r.id AS rider_id,
                    r.name AS rider_nombre,
                    r.foto_perfil AS rider_foto,
                    COUNT(p.id) AS servicios,
                    SUM(t.costo) AS total_tarifa,
                    MIN(p.rendicion) AS rendicion,
                    SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 THEN 1 ELSE 0 END) AS pendientes,
                    CASE p.id_turno 
                        WHEN 1 THEN 'Diurno'
                        WHEN 2 THEN 'Nocturno'
                    END AS turno,
                    a.nombre AS accion_nombre
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE 1=1";

        $params = [];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }
        if ($turno) {
            $sql .= " AND p.id_turno = :turno";
            $params['turno'] = $turno;
        }
        if ($rider) {
            $sql .= " AND p.id_rider = :rider";
            $params['rider'] = $rider;
        }
        if ($accion) {
            $sql .= " AND p.id_accion = :accion";
            $params['accion'] = $accion;
        }

        $sql .= " GROUP BY r.name
                ORDER BY r.name DESC";        

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduccionesByRider(
        int $riderId,
        ?string $fecha = null,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    p.id, 
                    p.fecha_creacion, 
                    p.rendicion, 
                    p.id_grupo,
                    t.costo AS tarifa_detalle,
                    a.nombre AS accion_nombre,
                    tu.turno AS turno, 
                    tu.url_icono AS url_icono,
                    g.nombre AS grupo_nombre,
                    g.icono AS icono,
                    p.total_factura, 
                    p.vuelto
                FROM produccion p
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN turnos tu ON p.id_turno = tu.id
                LEFT JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE p.id_rider = :riderId";

        $params = ['riderId' => $riderId];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = $grupoId;
        } elseif (($_SESSION['user_role'] ?? '') === 'operaciones' && isset($_SESSION['grupo_id'])) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = (int) $_SESSION['grupo_id'];
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :puntoControlId";
            $params['puntoControlId'] = $puntoControlId;
        }

        $sql .= " ORDER BY p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRiderIdByProduccionId(int $id): ?int
    {
        $sql = "SELECT id_rider FROM produccion WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetchColumn();

        return $result !== false ? (int) $result : null;
    }

    /*, turno, a.nombre*/
    public function getTurnos()
    {
        $sql = "SELECT * FROM turnos ORDER BY hora_inicio ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduccionResumenGlobal(?string $fecha = null, ?int $puntoControlId = null): array
    {
        if (!$fecha) {
            return [];
        }

        $sql = "SELECT 
                COUNT(DISTINCT p.id_rider) AS deliverys_activos,

                -- Pendientes totales (POS + efectivo)
                SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 THEN 1 ELSE 0 END) AS pendientes_totales,

                -- Cantidad de pendientes con POS
                SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 AND a.codigo = 'pos' THEN 1 ELSE 0 END) AS pendientes_pos,

                -- Cantidad de pendientes en efectivo
                SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 AND a.codigo = 'efectivo' THEN 1 ELSE 0 END) AS pendientes_efectivo,

                COUNT(*) AS total_servicios,
                SUM(CASE WHEN p.id_turno = 1 THEN 1 ELSE 0 END) AS mañana,
                SUM(CASE WHEN p.id_turno = 2 THEN 1 ELSE 0 END) AS tarde,
                SUM(CASE WHEN p.id_turno = 3 THEN 1 ELSE 0 END) AS noche,
                SUM(t.costo) AS total_produccion
            FROM produccion p
            JOIN acciones_rider a ON p.id_accion = a.id_accion
            JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
            JOIN grupos g ON p.id_grupo = g.id_grupo
            WHERE DATE(p.fecha_creacion) = :fecha";

        $params = ['fecha' => $fecha];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getProduccionPorDia(
        int $mes,
        int $anio,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    DATE(p.fecha_creacion) AS dia,
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    g.icono AS grupo_icono,
                    COUNT(DISTINCT p.id_rider) AS deliverys_activos,
                    SUM(CASE WHEN p.id_turno = 1 THEN 1 ELSE 0 END) AS mañana,
                    SUM(CASE WHEN p.id_turno = 2 THEN 1 ELSE 0 END) AS tarde,
                    SUM(CASE WHEN p.id_turno = 3 THEN 1 ELSE 0 END) AS noche,
                    SUM(t.costo) AS total_costo
                FROM produccion p
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE MONTH(p.fecha_creacion) = :mes 
                  AND YEAR(p.fecha_creacion) = :anio";

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
        }

        $sql .= " GROUP BY dia, g.id_grupo, g.nombre, g.icono
                  ORDER BY dia ASC, g.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':mes', $mes, PDO::PARAM_INT);
        $stmt->bindValue(':anio', $anio, PDO::PARAM_INT);
        if ($puntoControlId !== null && $puntoControlId > 0) {
            $stmt->bindValue(':punto_control_id', $puntoControlId, PDO::PARAM_INT);
        }
        if ($grupoId !== null && $grupoId > 0) {
            $stmt->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduccionResumenMensual(
        int $mes,
        int $anio,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    COUNT(DISTINCT p.id_rider) AS deliverys_activos_mes,
                    COUNT(*) AS total_envios_mes,
                    COALESCE(SUM(t.costo), 0) AS total_costo_mes
                FROM produccion p
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE MONTH(p.fecha_creacion) = :mes 
                  AND YEAR(p.fecha_creacion) = :anio";

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':mes', $mes, PDO::PARAM_INT);
        $stmt->bindValue(':anio', $anio, PDO::PARAM_INT);
        if ($puntoControlId !== null && $puntoControlId > 0) {
            $stmt->bindValue(':punto_control_id', $puntoControlId, PDO::PARAM_INT);
        }
        if ($grupoId !== null && $grupoId > 0) {
            $stmt->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTotalesPorMes(
        int $mes,
        int $anio,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    COUNT(DISTINCT p.id_rider) AS deliverys_activos,
                    SUM(CASE WHEN p.id_turno = 1 THEN 1 ELSE 0 END) AS mañana,
                    SUM(CASE WHEN p.id_turno = 2 THEN 1 ELSE 0 END) AS tarde,
                    SUM(CASE WHEN p.id_turno = 3 THEN 1 ELSE 0 END) AS noche,
                    COALESCE(SUM(t.costo), 0) AS total_costo
                FROM produccion p
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE MONTH(p.fecha_creacion) = :mes 
                  AND YEAR(p.fecha_creacion) = :anio";

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':mes', $mes, PDO::PARAM_INT);
        $stmt->bindValue(':anio', $anio, PDO::PARAM_INT);
        if ($puntoControlId !== null && $puntoControlId > 0) {
            $stmt->bindValue(':punto_control_id', $puntoControlId, PDO::PARAM_INT);
        }
        if ($grupoId !== null && $grupoId > 0) {
            $stmt->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getMaxIdByMes(
        int $mes,
        int $anio,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): int {
        $sql = "SELECT COALESCE(MAX(p.id), 0)
                FROM produccion p
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE MONTH(p.fecha_creacion) = :mes
                  AND YEAR(p.fecha_creacion) = :anio";
        $params = ['mes' => $mes, 'anio' => $anio];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getProduccionesConDetalle_Deprecated(
        ?string $fecha = null,
        ?int $turno = null,
        ?int $rider = null,
        ?int $accion = null
    ): array {
        $sql = "SELECT p.id, p.id_rider, r.name AS rider_nombre, r.foto_perfil AS rider_foto,
                    p.total_factura, p.rendicion, a.codigo AS accion_codigo,
                    t.costo AS tarifa, p.id_grupo
                FROM produccion p
                JOIN riders r ON p.id_rider = r.id
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE 1=1";
        $params = [];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }
        if ($turno) {
            $sql .= " AND p.id_turno = :turno";
            $params['turno'] = $turno;
        }
        if ($rider) {
            $sql .= " AND p.id_rider = :rider";
            $params['rider'] = $rider;
        }
        if ($accion) {
            $sql .= " AND p.id_accion = :accion";
            $params['accion'] = $accion;
        }

        // 👇 filtro automático para operaciones
        if ($_SESSION['user_role'] === 'operaciones' && isset($_SESSION['grupo_id'])) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = $_SESSION['grupo_id'];
        }

        $sql .= " ORDER BY r.name ASC, p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar por Rider
        $producciones = [];
        foreach ($rows as $row) {
            $riderId = $row['id_rider'];
            if (!isset($producciones[$riderId])) {
                $producciones[$riderId] = [
                    'rider_id'     => $riderId,
                    'rider_nombre' => $row['rider_nombre'],
                    'rider_foto'   => $row['rider_foto'],
                    'id_grupo'     => $row['id_grupo'],
                    'facturas'     => [],
                    'tarifas'      => [],
                    'total_tarifa' => 0
                ];
            }

            $icono = $row['accion_codigo'] === 'efectivo' ? '💵' :
                    ($row['accion_codigo'] === 'pos' ? '💳' : '📦');

            $producciones[$riderId]['facturas'][] = [
                'monto'       => $row['total_factura'],
                'accion_icono'=> $icono,
                'rendicion'   => ($row['accion_codigo'] === 'entrega') ? 1 : $row['rendicion']
            ];

            $producciones[$riderId]['tarifas'][] = [
                'costo' => $row['tarifa']
            ];

            $producciones[$riderId]['total_tarifa'] += $row['tarifa'];
        }

        return array_values($producciones);
    }

    public function getProduccionesConDetalle(
        ?string $fecha = null,
        ?int $turno = null,
        ?int $rider = null,
        ?int $accion = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT p.id, p.id_rider, r.name AS rider_nombre, r.foto_perfil AS rider_foto,
                    p.total_factura, p.rendicion, a.codigo AS accion_codigo,
                    t.costo AS tarifa, p.id_grupo, g.nombre AS grupo_nombre, g.icono AS grupo_icono
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE 1=1";
        $params = [];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }
        if ($turno) {
            $sql .= " AND p.id_turno = :turno";
            $params['turno'] = $turno;
        }
        if ($rider) {
            $sql .= " AND p.id_rider = :rider";
            $params['rider'] = $rider;
        }
        if ($accion) {
            $sql .= " AND p.id_accion = :accion";
            $params['accion'] = $accion;
        }

        // Filtro automático para operaciones
        if (($_SESSION['user_role'] ?? '') === 'operaciones' && isset($_SESSION['grupo_id'])) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = (int) $_SESSION['grupo_id'];
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :puntoControlId";
            $params['puntoControlId'] = $puntoControlId;
        }

        $sql .= " ORDER BY g.nombre ASC, r.name ASC, p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar por Grupo y Rider
        $producciones = [];
        foreach ($rows as $row) {
            $grupoId = $row['id_grupo'];
            if (!isset($producciones[$grupoId])) {
                $producciones[$grupoId] = [
                    'grupo_id'     => $grupoId,
                    'grupo_nombre' => $row['grupo_nombre'],
                    'grupo_icono'  => $row['grupo_icono'], 
                    'riders'       => []
                ];
            }

            $riderId = $row['id_rider'];
            if (!isset($producciones[$grupoId]['riders'][$riderId])) {
                $producciones[$grupoId]['riders'][$riderId] = [
                    'rider_id'     => $riderId,
                    'rider_nombre' => $row['rider_nombre'],
                    'rider_foto'   => $row['rider_foto'],
                    'facturas'     => [],
                    'tarifas'      => [],
                    'total_tarifa' => 0
                ];
            }

            $icono = $row['accion_codigo'] === 'efectivo' ? '💵' :
                    ($row['accion_codigo'] === 'pos' ? '💳' : '📦');

            $producciones[$grupoId]['riders'][$riderId]['facturas'][] = [
                'monto'       => $row['total_factura'],
                'accion_icono'=> $icono,
                'rendicion'   => ($row['accion_codigo'] === 'entrega') ? 1 : $row['rendicion']
            ];

            $producciones[$grupoId]['riders'][$riderId]['tarifas'][] = [
                'costo' => $row['tarifa']
            ];

            $producciones[$grupoId]['riders'][$riderId]['total_tarifa'] += $row['tarifa'];
        }

        return array_values($producciones);
    }

    public function getRidersByGrupo(int $grupoId): array
    {
        $sql = "
            SELECT DISTINCT
                u.id,
                u.name,
                u.phone,
                u.email
            FROM usuarios u
            INNER JOIN rider_grupo rg
                ON rg.rider_id = u.id
            WHERE
                rg.grupo_id = :grupo_id
                AND u.role_id = 3
                AND u.is_active = 1
            ORDER BY u.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getByRider(int $riderId, ?string $fecha = null, ?int $grupoId = null): array
    {
        $sql = "SELECT p.id, p.fecha_creacion, p.rendicion, 
                    t.costo AS tarifa_detalle,
                    a.nombre AS accion_nombre,
                    tu.turno AS turno, tu.url_icono AS url_icono,
                    g.nombre AS grupo_nombre,
                    g.icono AS icono,
                    p.total_factura, p.vuelto
                FROM produccion p
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN turnos tu ON p.id_turno = tu.id
                JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE p.id_rider = :riderId";

        $params = ['riderId' => $riderId];

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = $grupoId;
        } elseif ($_SESSION['user_role'] === 'operaciones' && isset($_SESSION['grupo_id'])) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = (int) $_SESSION['grupo_id'];
        }

        $sql .= " ORDER BY p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduccionResumenPorGrupo(?string $fecha = null, ?int $grupoId = null): array
    {
        if (!$fecha || $grupoId === null || $grupoId <= 0) {
            return [];
        }

        $sql = "SELECT 
                    COUNT(DISTINCT p.id_rider) AS deliverys_activos,

                    SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 THEN 1 ELSE 0 END) AS pendientes_totales,
                    SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 AND a.codigo = 'pos' THEN 1 ELSE 0 END) AS pendientes_pos,
                    SUM(CASE WHEN a.requiere_factura = 1 AND p.rendicion = 0 AND a.codigo = 'efectivo' THEN 1 ELSE 0 END) AS pendientes_efectivo,

                    COUNT(*) AS total_servicios,
                    SUM(CASE WHEN p.id_turno = 1 THEN 1 ELSE 0 END) AS mañana,
                    SUM(CASE WHEN p.id_turno = 2 THEN 1 ELSE 0 END) AS tarde,
                    SUM(CASE WHEN p.id_turno = 3 THEN 1 ELSE 0 END) AS noche,
                    SUM(t.costo) AS total_produccion
                FROM produccion p
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE DATE(p.fecha_creacion) = :fecha
                AND p.id_grupo = :grupoId";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'fecha' => $fecha,
            'grupoId' => $grupoId,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTarifasByGrupo(int $grupoId): array {
        $sql = "SELECT dt.id, dt.costo
                FROM detalles_tarifas dt
                JOIN encabezado_tarifa et 
                ON dt.id_encabezado_tarifa = et.id_encabezado_tarifa
                JOIN grupo_encabezado_tarifa ge 
                ON ge.id_encabezado_tarifa = et.id_encabezado_tarifa
                WHERE ge.id_grupo = :grupo_id
                AND et.is_active = 1 
                AND dt.disponible = 1
                ORDER BY dt.costo ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':grupo_id', $grupoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Devuelve producciones de un rider, con filtros opcionales por grupo y fecha.
     */
    public function getProduccionPorRider(int $riderId, ?int $grupoId = null, ?string $fecha = null): array {
        $sql = "SELECT 
                    p.id,
                    p.fecha_creacion,
                    r.name AS rider_nombre,
                    r.foto_perfil AS rider_foto,
                    g.nombre AS grupo_nombre,
                    g.icono AS grupo_icono,
                    tu.turno AS turno,
                    a.nombre AS accion,
                    t.costo AS tarifa_detalle,
                    p.id_accion,
                    p.total_factura,
                    p.vuelto,
                    p.rendicion,
                    a.codigo AS accion_codigo,
                    a.requiere_factura
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN usuarios u ON p.id_usuario = u.id
                JOIN turnos tu ON p.id_turno = tu.id
                JOIN grupos g ON p.id_grupo = g.id_grupo
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                WHERE p.id_rider = :riderId";

        $params = ['riderId' => $riderId];

        if ($grupoId) {
            $sql .= " AND p.id_grupo = :grupoId";
            $params['grupoId'] = $grupoId;
        }

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
            $params['fecha'] = $fecha;
        }

        $sql .= " ORDER BY p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getResumenPorGrupo(int $riderId, ?string $fecha = null, ?string $id_grupo = null): array {
        $sql = "SELECT g.nombre AS grupo_nombre, g.icono AS grupo_icono,
                    COUNT(*) AS servicios,
                    SUM(t.costo) AS costos
                FROM produccion p
                JOIN grupos g ON p.id_grupo = g.id_grupo
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE p.id_rider = :riderId";

        if ($fecha) {
            $sql .= " AND DATE(p.fecha_creacion) = :fecha";
        }

        if ($id_grupo) {
            $sql .= " AND p.id_grupo = :id_grupo";
        }

        $sql .= " GROUP BY g.id_grupo, g.nombre, g.icono";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':riderId', $riderId, PDO::PARAM_INT);
        if ($fecha) $stmt->bindParam(':fecha', $fecha);
        if ($id_grupo) $stmt->bindParam(':id_grupo', $id_grupo);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTurnosByGrupo(int $grupoId): array
    {
        $turnoModel = new TurnoModel();
        return $turnoModel->getActivosByGrupo($grupoId);
    }

    public function getAllProduccionConRiders(?string $fecha = null, ?int $puntoControlId = null): array
    {
        $sql = "SELECT p.id, p.id_rider, r.name AS rider_nombre,
                    r.foto_perfil AS rider_foto,
                    p.total_factura, p.rendicion,
                    a.codigo AS accion_codigo,
                    t.costo AS tarifa,
                    p.id_grupo, g.nombre AS grupo_nombre, g.icono AS grupo_icono
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE DATE(p.fecha_creacion) = :fecha";

        $params = ['fecha' => $fecha];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        $sql .= " ORDER BY g.nombre ASC, r.name ASC, p.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $producciones = [];
        foreach ($rows as $row) {
            $grupoId = $row['id_grupo'];
            if (!isset($producciones[$grupoId])) {
                $producciones[$grupoId] = [
                    'grupo_id'           => $grupoId,
                    'grupo_nombre'       => $row['grupo_nombre'],
                    'grupo_icono'        => $row['grupo_icono'],
                    'importe'            => 0,
                    'cantidad_servicios' => 0,
                    'riders'             => []
                ];
            }

            $riderId = $row['id_rider'];
            if (!isset($producciones[$grupoId]['riders'][$riderId])) {
                $producciones[$grupoId]['riders'][$riderId] = [
                    'rider_id'     => $riderId,
                    'rider_nombre' => $row['rider_nombre'],
                    'rider_foto'   => $row['rider_foto'],
                    'facturas'     => [],
                    'tarifas'      => [],
                    'total_tarifa' => 0
                ];
            }

            $icono = $row['accion_codigo'] === 'efectivo' ? '💵' :
                    ($row['accion_codigo'] === 'pos' ? '💳' : '📦');

            $producciones[$grupoId]['riders'][$riderId]['facturas'][] = [
                'monto'       => $row['total_factura'],
                'accion_icono'=> $icono,
                'rendicion'   => ($row['accion_codigo'] === 'entrega') ? 1 : $row['rendicion']
            ];

            $producciones[$grupoId]['riders'][$riderId]['tarifas'][] = [
                'costo' => $row['tarifa']
            ];

            $producciones[$grupoId]['riders'][$riderId]['total_tarifa'] += $row['tarifa'];
            $producciones[$grupoId]['importe'] += (float)$row['tarifa'];
            $producciones[$grupoId]['cantidad_servicios']++;
        }

        return array_values($producciones);
    }

    public function getNuevasProduccionesSSE(
        int $ultimoId,
        string $fecha,
        ?int $grupoId = null,
        ?int $riderUserId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    p.id,
                    p.fecha_creacion,
                    DATE_FORMAT(p.fecha_creacion, '%d-%m-%Y') AS fecha_formateada,
                    DATE_FORMAT(p.fecha_creacion, '%H:%i') AS hora_formateada,
                    p.id_rider,
                    r.name AS rider_nombre,
                    COALESCE(NULLIF(r.foto_perfil, ''), 'default.png') AS rider_foto,
                    p.id_grupo,
                    g.nombre AS grupo_nombre,
                    g.icono AS grupo_icono,
                    p.id_turno,
                    tu.turno AS turno_nombre,
                    t.costo AS tarifa,
                    a.codigo AS accion_codigo,
                    a.nombre AS accion_nombre,
                    a.requiere_factura,
                    p.total_factura,
                    p.vuelto,
                    CASE WHEN a.codigo = 'entrega' THEN 1 ELSE p.rendicion END AS rendicion
                FROM produccion p
                JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                JOIN grupos g ON p.id_grupo = g.id_grupo
                JOIN turnos tu ON p.id_turno = tu.id
                JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                WHERE p.id > :ultimo_id
                  AND DATE(p.fecha_creacion) = :fecha";

        $params = [
            'ultimo_id' => $ultimoId,
            'fecha'     => $fecha,
        ];

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($riderUserId !== null && $riderUserId > 0) {
            $sql .= " AND p.id_rider = :rider_id";
            $params['rider_id'] = $riderUserId;
        }

        $sql .= " ORDER BY p.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMaxIdByFecha(string $fecha, ?int $puntoControlId = null, ?int $grupoId = null): int
    {
        $sql = "SELECT COALESCE(MAX(p.id), 0)
                FROM produccion p
                JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE DATE(p.fecha_creacion) = :fecha";

        $params = ['fecha' => $fecha];

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getHuellaEstadoDia(
        string $fecha,
        ?int $grupoId = null,
        ?int $riderUserId = null,
        ?int $puntoControlId = null
    ): string {
        $sql = "SELECT 
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN a.codigo = 'entrega' THEN 1 ELSE p.rendicion END), 0) AS rendidos
                FROM produccion p
                JOIN acciones_rider a ON p.id_accion = a.id_accion
                JOIN grupos g ON p.id_grupo = g.id_grupo
                WHERE DATE(p.fecha_creacion) = :fecha";

        $params = ['fecha' => $fecha];

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        } elseif ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($riderUserId !== null && $riderUserId > 0) {
            $sql .= " AND p.id_rider = :rider_id";
            $params['rider_id'] = $riderUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return ((int) ($row['total'] ?? 0)) . ':' . ((int) ($row['rendidos'] ?? 0));
    }

        /**
     * Resumen semanal agrupado por Empresa/Grupo (Postura 1: Facturación a empresas).
     */
    public function getResumenSemanalPorGrupo(
        string $fechaInicio,
        string $fechaFin,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    COALESCE(NULLIF(g.icono, ''), 'default.png') AS grupo_icono,
                    COUNT(DISTINCT p.id_rider) AS riders_activos,
                    COUNT(p.id) AS total_servicios,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 0 THEN 1 ELSE 0 END) AS lunes,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 1 THEN 1 ELSE 0 END) AS martes,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 2 THEN 1 ELSE 0 END) AS miercoles,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 3 THEN 1 ELSE 0 END) AS jueves,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 4 THEN 1 ELSE 0 END) AS viernes,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 5 THEN 1 ELSE 0 END) AS sabado,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 6 THEN 1 ELSE 0 END) AS domingo,
                    COALESCE(SUM(t.costo), 0) AS total_abonar
                FROM produccion p
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE DATE(p.fecha_creacion) BETWEEN :fecha_inicio AND :fecha_fin";

        $params = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin'    => $fechaFin,
        ];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        }

        $sql .= " GROUP BY g.id_grupo, g.nombre, g.icono
                  ORDER BY g.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resumen semanal agrupado por Rider y Empresa/Grupo con desglose diario Lun-Dom.
     */
    public function getResumenSemanalPorRider(
        string $fechaInicio,
        string $fechaFin,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    r.id AS rider_id,
                    r.name AS rider_nombre,
                    COALESCE(NULLIF(r.foto_perfil, ''), 'default.png') AS rider_foto,
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    COALESCE(NULLIF(g.icono, ''), 'default.png') AS grupo_icono,
                    COUNT(p.id) AS total_servicios,
                    COALESCE(SUM(t.costo), 0) AS total_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 0 THEN 1 ELSE 0 END) AS lun_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 0 THEN t.costo ELSE 0 END), 0) AS lun_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 1 THEN 1 ELSE 0 END) AS mar_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 1 THEN t.costo ELSE 0 END), 0) AS mar_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 2 THEN 1 ELSE 0 END) AS mie_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 2 THEN t.costo ELSE 0 END), 0) AS mie_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 3 THEN 1 ELSE 0 END) AS jue_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 3 THEN t.costo ELSE 0 END), 0) AS jue_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 4 THEN 1 ELSE 0 END) AS vie_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 4 THEN t.costo ELSE 0 END), 0) AS vie_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 5 THEN 1 ELSE 0 END) AS sab_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 5 THEN t.costo ELSE 0 END), 0) AS sab_bruto,
                    SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 6 THEN 1 ELSE 0 END) AS dom_serv,
                    COALESCE(SUM(CASE WHEN WEEKDAY(p.fecha_creacion) = 6 THEN t.costo ELSE 0 END), 0) AS dom_bruto
                FROM produccion p
                INNER JOIN usuarios r ON p.id_rider = r.id AND r.role_id = 3
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                WHERE DATE(p.fecha_creacion) BETWEEN :fecha_inicio AND :fecha_fin";

        $params = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin'    => $fechaFin,
        ];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        }

        $sql .= " GROUP BY r.id, r.name, r.foto_perfil, g.id_grupo, g.nombre, g.icono
                  ORDER BY r.name ASC, g.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el listado individual de servicios de un rider en una fecha específica
     * (opcionalmente filtrado por grupo/empresa y punto de control).
     */
    public function getDetalleServiciosRiderPorFecha(
        int $riderId,
        string $fecha,
        ?int $grupoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "SELECT 
                    p.id,
                    TIME_FORMAT(p.fecha_creacion, '%H:%i') AS hora,
                    g.nombre AS grupo_nombre,
                    COALESCE(tu.turno, 'Sin turno') AS turno_nombre,
                    a.codigo AS accion_codigo,
                    a.nombre AS accion_nombre,
                    COALESCE(p.total_factura, 0) AS total_factura,
                    COALESCE(p.vuelto, 0) AS vuelto,
                    CASE WHEN a.codigo = 'entrega' THEN 1 ELSE COALESCE(p.rendicion, 0) END AS rendicion,
                    COALESCE(t.costo, 0) AS tarifa_bruta
                FROM produccion p
                INNER JOIN grupos g ON p.id_grupo = g.id_grupo
                INNER JOIN acciones_rider a ON p.id_accion = a.id_accion
                INNER JOIN detalles_tarifas t ON p.id_detalle_tarifa = t.id
                LEFT JOIN turnos tu ON p.id_turno = tu.id
                WHERE p.id_rider = :rider_id
                  AND DATE(p.fecha_creacion) = :fecha";

        $params = [
            'rider_id' => $riderId,
            'fecha'    => $fecha,
        ];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params['punto_control_id'] = $puntoControlId;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND p.id_grupo = :grupo_id";
            $params['grupo_id'] = $grupoId;
        }

        $sql .= " ORDER BY p.fecha_creacion ASC, p.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTurnoActivoByIdYGrupo(int $turnoId, int $grupoId): ?array
    {
        if ($turnoId <= 0 || $grupoId <= 0) {
            return null;
        }

        $sql = "SELECT id, turno, hora_inicio, hora_fin, id_grupo, is_active
                FROM turnos
                WHERE id = :turno_id
                  AND id_grupo = :grupo_id
                  AND is_active = 1
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'turno_id' => $turnoId,
            'grupo_id' => $grupoId,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

}