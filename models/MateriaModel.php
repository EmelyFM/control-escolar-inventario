<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para materias asociadas a un grado académico (RN-05).
 */
final class MateriaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function getAll(?int $idGrado = null, bool $onlyActive = false): array
    {
        $sql = "SELECT
                    m.id_materia,
                    m.id_grado,
                    m.clave,
                    m.nombre,
                    m.activo,
                    g.numero_grado,
                    g.nombre AS grado_nombre
                FROM materias m
                INNER JOIN grados g ON g.id_grado = m.id_grado
                WHERE 1=1";
        $params = [];

        if ($idGrado !== null) {
            $sql .= " AND m.id_grado = :id_grado";
            $params[':id_grado'] = $idGrado;
        }
        if ($onlyActive) {
            $sql .= " AND m.activo = 1";
        }
        $sql .= " ORDER BY g.numero_grado ASC, m.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT m.id_materia, m.id_grado, m.clave, m.nombre, m.activo, g.nombre AS grado_nombre
                FROM materias m
                INNER JOIN grados g ON g.id_grado = m.id_grado
                WHERE m.id_materia = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsClave(string $clave, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM materias WHERE UPPER(clave) = UPPER(:clave)";
        $params = [':clave' => $clave];

        if ($excludeId !== null) {
            $sql .= " AND id_materia <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function existsNombreInGrado(int $idGrado, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM materias WHERE id_grado = :id_grado AND LOWER(nombre) = LOWER(:nombre)";
        $params = [':id_grado' => $idGrado, ':nombre' => $nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_materia <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(int $idGrado, string $clave, string $nombre, int $activo = 1): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO materias (id_grado, clave, nombre, activo) VALUES (:id_grado, :clave, :nombre, :activo)"
        );
        $stmt->execute([
            ':id_grado' => $idGrado,
            ':clave'    => $clave,
            ':nombre'   => $nombre,
            ':activo'   => $activo ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $idGrado, string $clave, string $nombre, int $activo): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE materias SET id_grado = :id_grado, clave = :clave, nombre = :nombre, activo = :activo WHERE id_materia = :id"
        );
        return $stmt->execute([
            ':id_grado' => $idGrado,
            ':clave'    => $clave,
            ':nombre'   => $nombre,
            ':activo'   => $activo ? 1 : 0,
            ':id'       => $id,
        ]);
    }

    public function hasDependencies(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM actividades WHERE id_materia = :id");
        $stmt->execute([':id' => $id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM materias WHERE id_materia = :id");
        return $stmt->execute([':id' => $id]);
    }
}
