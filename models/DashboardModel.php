
<?php
/**
 * models/Dashboard.php
 * Capa de acceso a datos para la entidad grupos.
 */
require_once __DIR__ . '/../config/Database.php';

class DashboardModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getNombrePuntoDeControl(){        
        $sql = "SELECT titulo FROM punto_control LIMIT 1"; // Buena práctica añadir LIMIT 1
        return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

        public function getMaxIdByMes(string $mes): int
    {
        $sql = "SELECT COALESCE(MAX(id), 0) FROM produccion WHERE DATE_FORMAT(fecha_creacion, '%Y-%m') = :mes";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['mes' => $mes]);
        return (int) $stmt->fetchColumn();
    }
   
}