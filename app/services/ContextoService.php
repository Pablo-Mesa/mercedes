<?php
/**
 * app/services/ContextoService.php
 * Gestiona el Contexto Global de trabajo en sesión: Ejercicio (Año) y Punto de Control.
 */
require_once __DIR__ . '/../../config/Database.php';

class ContextoService
{
    public static function inicializar(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_SESSION['user_role'] ?? '';
        if (!in_array($role, ['admin', 'operaciones'], true)) {
            return [
                'activo'          => false,
                'esAdmin'         => false,
                'anio'            => (int)date('Y'),
                'anios'           => [(int)date('Y')],
                'puntoControlId'  => 0,
                'puntoTitulo'     => '',
                'puntosControl'   => [],
            ];
        }

        $db = Database::getConnection();
        $anioActual = (int)date('Y');

        if ($role === 'operaciones') {
            $grupoId = (int)($_SESSION['grupo_id'] ?? 0);
            $punto = self::obtenerPuntoPorGrupo($db, $grupoId);

            $_SESSION['ctx_anio'] = $anioActual;
            $_SESSION['ctx_punto_control_id'] = (int)($punto['id'] ?? 0);

            return [
                'activo'          => true,
                'esAdmin'         => false,
                'anio'            => $anioActual,
                'anios'           => [$anioActual],
                'puntoControlId'  => (int)($punto['id'] ?? 0),
                'puntoTitulo'     => (string)($punto['titulo'] ?? 'Sin asignar'),
                'puntosControl'   => $punto ? [$punto] : [],
            ];
        }

        // Rol admin: lista años disponibles y puntos de control activos ordenados alfabéticamente
        $anios = self::obtenerAniosDisponibles($db, $anioActual);
        $puntos = self::obtenerPuntosActivos($db);

        $ctxAnio = isset($_SESSION['ctx_anio']) ? (int)$_SESSION['ctx_anio'] : $anioActual;
        if (!in_array($ctxAnio, $anios, true)) {
            $ctxAnio = $anioActual;
        }

        $idsValidos = array_map(static fn(array $p): int => (int)$p['id'], $puntos);
        $ctxPuntoId = isset($_SESSION['ctx_punto_control_id']) ? (int)$_SESSION['ctx_punto_control_id'] : 0;

        if ($ctxPuntoId <= 0 || !in_array($ctxPuntoId, $idsValidos, true)) {
            $ctxPuntoId = !empty($idsValidos) ? $idsValidos[0] : 0;
        }

        $_SESSION['ctx_anio'] = $ctxAnio;
        $_SESSION['ctx_punto_control_id'] = $ctxPuntoId;

        $puntoTitulo = '';
        foreach ($puntos as $p) {
            if ((int)$p['id'] === $ctxPuntoId) {
                $puntoTitulo = (string)$p['titulo'];
                break;
            }
        }

        return [
            'activo'          => true,
            'esAdmin'         => true,
            'anio'            => $ctxAnio,
            'anios'           => $anios,
            'puntoControlId'  => $ctxPuntoId,
            'puntoTitulo'     => $puntoTitulo,
            'puntosControl'   => $puntos,
        ];
    }

    public static function actualizar(int $anio, int $puntoControlId): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_SESSION['user_role'] ?? '';
        if ($role !== 'admin') {
            return ['success' => false, 'message' => 'No autorizado para cambiar el contexto.'];
        }

        $db = Database::getConnection();
        $anioActual = (int)date('Y');
        $anios = self::obtenerAniosDisponibles($db, $anioActual);
        $puntos = self::obtenerPuntosActivos($db);

        if (!in_array($anio, $anios, true)) {
            return ['success' => false, 'message' => 'El ejercicio seleccionado no es válido.'];
        }

        $puntoEncontrado = null;
        foreach ($puntos as $p) {
            if ((int)$p['id'] === $puntoControlId) {
                $puntoEncontrado = $p;
                break;
            }
        }

        if ($puntoEncontrado === null) {
            return ['success' => false, 'message' => 'El punto de control seleccionado no existe o está inactivo.'];
        }

        $_SESSION['ctx_anio'] = $anio;
        $_SESSION['ctx_punto_control_id'] = $puntoControlId;

        return [
            'success'          => true,
            'anio'             => $anio,
            'punto_control_id' => $puntoControlId,
            'punto_titulo'     => (string)$puntoEncontrado['titulo'],
            'message'          => "Contexto: {$puntoEncontrado['titulo']} ({$anio})",
        ];
    }

    public static function getAnioActivo(): int
    {
        $ctx = self::inicializar();
        return (int)$ctx['anio'];
    }

    public static function getPuntoControlActivoId(): int
    {
        $ctx = self::inicializar();
        return (int)$ctx['puntoControlId'];
    }

    private static function obtenerPuntosActivos(PDO $db): array
    {
        $stmt = $db->query("SELECT id, titulo FROM punto_control WHERE activo = 1 ORDER BY titulo ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function obtenerPuntoPorGrupo(PDO $db, int $grupoId): ?array
    {
        if ($grupoId <= 0) {
            return null;
        }
        $sql = "SELECT pc.id, pc.titulo
                FROM grupos g
                INNER JOIN punto_control pc ON pc.id = g.id_punto_control
                WHERE g.id_grupo = :grupo_id
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute(['grupo_id' => $grupoId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    private static function obtenerAniosDisponibles(PDO $db, int $anioActual): array
    {
        $anios = [$anioActual];
        try {
            $stmt = $db->query("
                SELECT DISTINCT YEAR(fecha_creacion) AS anio
                FROM produccion
                WHERE fecha_creacion IS NOT NULL
                ORDER BY anio DESC
            ");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $y = (int)($row['anio'] ?? 0);
                if ($y > 2000 && !in_array($y, $anios, true)) {
                    $anios[] = $y;
                }
            }
        } catch (Throwable $e) {
            // Si aún no hay registros, conserva el año actual
        }
        rsort($anios);
        return $anios;
    }

}
