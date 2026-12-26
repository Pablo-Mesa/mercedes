<?php
/**
 * models/AsistenciaModel.php
 * Representa la entidad Asistencia y acceso directo a la tabla asistencias.
 */

require_once __DIR__ . '/../config/Database.php';

class AsistenciaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Insertar nueva asistencia
     */
    public function insert(array $data): bool
    {
        $sql = "INSERT INTO asistencias 
                (rider_id, grupo_id, turno_id, fecha, hora, tipo, dispositivo, ip_registro, lat, lon, punto_control_id, observaciones) 
                VALUES (:rider_id, :grupo_id, :turno_id, :fecha, :hora, :tipo, :dispositivo, :ip_registro, :lat, :lon, :punto_control_id, :observaciones)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':rider_id'        => $data['rider_id'],
            ':grupo_id'        => $data['grupo_id'],
            ':turno_id'        => $data['turno_id'],
            ':fecha'           => $data['fecha'],
            ':hora'            => $data['hora'],
            ':tipo'            => $data['tipo'],
            ':dispositivo'     => $data['dispositivo'],
            ':ip_registro'     => $data['ip_registro'],
            ':lat'             => $data['lat'],
            ':lon'             => $data['lon'],
            ':punto_control_id'=> $data['punto_control_id'],
            ':observaciones'   => $data['observaciones'],
        ]);
    }

    /**
     * Obtener asistencias por rider y fecha
     */
    public function getByRiderAndDate(int $riderId, string $fecha): array
    {
        $sql = "SELECT a.*, g.nombre AS empresa, g.icono as grupo_icono
                FROM asistencias a
                LEFT JOIN grupos g ON a.grupo_id = g.id_grupo
                WHERE a.rider_id = :rider_id AND a.fecha = :fecha
                ORDER BY a.hora ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rider_id' => $riderId,
            ':fecha'    => $fecha,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Validar duplicados (ej. dos entradas seguidas)
     */
    public function existeMarcacionDuplicada(int $riderId, string $tipo, string $fecha): bool
    {
        $sql = "SELECT COUNT(*) as total 
                FROM asistencias 
                WHERE rider_id = :rider_id AND tipo = :tipo AND fecha = :fecha";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rider_id' => $riderId,
            ':tipo'     => $tipo,
            ':fecha'    => $fecha,
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] > 0;
    }

    /**
     * Obtener datos de un punto de control
     */
    public function getPuntoControlById(int $id): ?array
    {
        $sql = "SELECT * FROM punto_control WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Obtener todas las asistencias por fecha y filtros opcionales (para admin/operaciones)
     */
    public function getByDate(
        string $fecha,
        ?int $grupoId = null,
        ?int $turnoId = null,
        ?int $puntoControlId = null
    ): array {
        $sql = "
            SELECT 
                a.*, 
                u.name AS rider_name, 
                u.phone AS rider_contacto, 
                u.foto_perfil,
                g.nombre AS grupo_nombre,
                g.id_punto_control,
                pc.titulo AS punto_control_titulo,
                t.turno AS turno_nombre
            FROM asistencias a 
            INNER JOIN usuarios u ON a.rider_id = u.id AND u.role_id = 3 
            LEFT JOIN grupos g ON a.grupo_id = g.id_grupo
            LEFT JOIN punto_control pc ON g.id_punto_control = pc.id
            LEFT JOIN turnos t ON a.turno_id = t.id
            WHERE a.fecha = :fecha
        ";

        $params = [':fecha' => $fecha];

        if ($puntoControlId !== null && $puntoControlId > 0) {
            $sql .= " AND g.id_punto_control = :punto_control_id";
            $params[':punto_control_id'] = $puntoControlId;
        }

        if ($grupoId !== null && $grupoId > 0) {
            $sql .= " AND a.grupo_id = :grupo_id";
            $params[':grupo_id'] = $grupoId;
        }

        if ($turnoId !== null && $turnoId > 0) {
            $sql .= " AND a.turno_id = :turno_id";
            $params[':turno_id'] = $turnoId;
        }

        $sql .= " ORDER BY a.hora ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener hora de entrada registrada para un turno
     */
    public function getHoraEntrada(int $riderId, int $grupoId, int $turnoId, string $fecha): ?string
    {
        $sql = "SELECT hora 
                FROM asistencias 
                WHERE rider_id = :rider_id 
                  AND grupo_id = :grupo_id 
                  AND turno_id = :turno_id 
                  AND fecha = :fecha 
                  AND tipo = 'entrada'
                ORDER BY hora ASC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rider_id' => $riderId,
            ':grupo_id' => $grupoId,
            ':turno_id' => $turnoId,
            ':fecha'    => $fecha,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['hora'] ?? null;
    }

    /**
     * Obtener hora de salida registrada para un turno
     */
    public function getHoraSalida(int $riderId, int $grupoId, int $turnoId, string $fecha): ?string
    {
        $sql = "SELECT hora 
                FROM asistencias 
                WHERE rider_id = :rider_id 
                  AND grupo_id = :grupo_id 
                  AND turno_id = :turno_id 
                  AND fecha = :fecha 
                  AND tipo = 'salida'
                ORDER BY hora ASC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rider_id' => $riderId,
            ':grupo_id' => $grupoId,
            ':turno_id' => $turnoId,
            ':fecha'    => $fecha,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['hora'] ?? null;
    }
}
