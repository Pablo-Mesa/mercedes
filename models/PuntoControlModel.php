<?php
/**
 * models/PuntoControlModel.php
 * Modelo para la gestión de múltiples Puntos de Control.
 */
require_once __DIR__ . '/../config/Database.php';

class PuntoControlModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lista todos los puntos de control para la tabla de administración.
     */
    public function getAllFull(): array
    {
        $sql = "SELECT id, titulo, barrio, direccion, contacto, latitud, longitud,
                       radio_metros, activo, fecha_creacion, fecha_actualizacion
                FROM punto_control
                ORDER BY activo DESC, titulo ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista solo los puntos de control activos (para selectores en Empresas/Grupos).
     */
    public function getAll(): array
    {
        $sql = "SELECT id, titulo
                FROM punto_control
                WHERE activo = 1
                ORDER BY titulo ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene un punto de control específico por su ID.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM punto_control WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result !== false ? $result : null;
    }

    /**
     * Compatibilidad: devuelve el primer punto de control activo.
     */
    public function get(): ?array
    {
        $sql = "SELECT * FROM punto_control WHERE activo = 1 ORDER BY id ASC LIMIT 1";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result !== false ? $result : null;
    }

    public static function isConfigured(?array $point): bool
    {
        if ($point === null) {
            return false;
        }

        $placeholderValues = ['predeterminado', 'por definir', 'sin configurar'];
        foreach (['titulo', 'barrio', 'direccion'] as $field) {
            $value = strtolower(trim((string)($point[$field] ?? '')));
            if ($value === '' || in_array($value, $placeholderValues, true)) {
                return false;
            }
        }

        $latitude  = $point['latitud'] ?? null;
        $longitude = $point['longitud'] ?? null;
        $radius    = $point['radio_metros'] ?? $point['radio'] ?? null;

        return is_numeric($latitude)
            && is_numeric($longitude)
            && (float)$latitude >= -90
            && (float)$latitude <= 90
            && (float)$longitude >= -180
            && (float)$longitude <= 180
            && !((float)$latitude === 0.0 && (float)$longitude === 0.0)
            && is_numeric($radius)
            && (int)$radius > 0
            && (int)$radius <= 10000;
    }

    /**
     * Crea un nuevo punto de control y devuelve su ID.
     */
    public function create(array $data): int|false
    {
        if (!self::isConfigured($data)) {
            return false;
        }

        $sql = "INSERT INTO punto_control
                    (titulo, barrio, direccion, contacto, latitud, longitud, radio_metros, activo)
                VALUES
                    (:titulo, :barrio, :direccion, :contacto, :latitud, :longitud, :radio, :activo)";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'titulo'    => $data['titulo'],
            'barrio'    => $data['barrio'],
            'direccion' => $data['direccion'],
            'contacto'  => $data['contacto'] !== '' ? $data['contacto'] : null,
            'latitud'   => $data['latitud'],
            'longitud'  => $data['longitud'],
            'radio'     => (int)$data['radio'],
            'activo'    => isset($data['activo']) ? (int)$data['activo'] : 1,
        ]);

        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Actualiza un punto de control existente por ID.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || !self::isConfigured($data)) {
            return false;
        }

        $sql = "UPDATE punto_control
                SET titulo = :titulo,
                    barrio = :barrio,
                    direccion = :direccion,
                    contacto = :contacto,
                    latitud = :latitud,
                    longitud = :longitud,
                    radio_metros = :radio,
                    activo = :activo,
                    fecha_actualizacion = NOW()
                WHERE id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id'        => $id,
            'titulo'    => $data['titulo'],
            'barrio'    => $data['barrio'],
            'direccion' => $data['direccion'],
            'contacto'  => $data['contacto'] !== '' ? $data['contacto'] : null,
            'latitud'   => $data['latitud'],
            'longitud'  => $data['longitud'],
            'radio'     => (int)$data['radio'],
            'activo'    => isset($data['activo']) ? (int)$data['activo'] : 1,
        ]);
    }

    /**
     * Activa o desactiva un punto de control.
     */
    public function toggleActivo(int $id, int $activo): bool
    {
        $stmt = $this->db->prepare("UPDATE punto_control SET activo = :activo WHERE id = :id LIMIT 1");
        return $stmt->execute([
            'id'     => $id,
            'activo' => $activo === 1 ? 1 : 0,
        ]);
    }
}
