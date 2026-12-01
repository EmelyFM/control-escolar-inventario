<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para el catálogo de grados académicos.
 */
final class GradoModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Lista los grados ordenados por número de grado.
     */
    public function getAll(bool $onlyActive = false): array
    {
        $sql = "SELECT
                    g.id_grado,
                    g.numero_grado,
                    g.nombre,
                    g.activo,
                    (SELECT COUNT(*) FROM grupos gr WHERE gr.id_grado = g.id_grado AND gr.activo = 1) AS total_grupos,
                    (SELECT COUNT(*) FROM materias m WHERE m.id_grado = g.id_grado AND m.activo = 1) AS total_materias
                FROM grados g";
        if ($onlyActive) {
            $sql .= " WHERE g.activo = 1";
        }
        $sql .= " ORDER BY g.numero_grado ASC";

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id_grado, numero_grado, nombre, activo FROM grados WHERE id_grado = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByNumeroOrNombre(int $numero, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM grados WHERE (numero_grado = :numero OR LOWER(nombre) = LOWER(:nombre))";
        $params = [':numero' => $numero, ':nombre' => $nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_grado <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(int $numero, string $nombre, int $activo = 1): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO grados (numero_grado, nombre, activo) VALUES (:numero, :nombre, :activo)"
        );
        $stmt->execute([
            ':numero' => $numero,
            ':nombre' => $nombre,
            ':activo' => $activo ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $numero, string $nombre, int $activo): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE grados SET numero_grado = :numero, nombre = :nombre, activo = :activo WHERE id_grado = :id"
        );
        return $stmt->execute([
            ':numero' => $numero,
            ':nombre' => $nombre,
            ':activo' => $activo ? 1 : 0,
            ':id'     => $id,
        ]);
    }

    public function hasDependencies(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM grupos WHERE id_grado = :id1) +
                (SELECT COUNT(*) FROM materias WHERE id_grado = :id2)"
        );
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM grados WHERE id_grado = :id");
        return $stmt->execute([':id' => $id]);
    }
}
