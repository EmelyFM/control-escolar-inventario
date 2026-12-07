<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para materias asociadas a un grado académico (RN-05).
 */
final class MateriaModel extends BaseSchoolModel
{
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
            $sql .= " AND m.id_grado = ?";
            $params[] = $idGrado;
        }
        if ($onlyActive) {
            $sql .= " AND m.activo = 1";
        }
        $sql .= " ORDER BY g.numero_grado ASC, m.nombre ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT m.id_materia, m.id_grado, m.clave, m.nombre, m.activo, g.nombre AS grado_nombre
                FROM materias m
                INNER JOIN grados g ON g.id_grado = m.id_grado
                WHERE m.id_materia = ?
                LIMIT 1";
        return $this->db->query($sql, [$id])->getRowArray() ?: null;
    }

    public function existsClave(string $clave, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM materias WHERE UPPER(clave) = UPPER(?)";
        $params = [$clave];

        if ($excludeId !== null) {
            $sql .= " AND id_materia <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function existsNombreInGrado(int $idGrado, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM materias WHERE id_grado = ? AND LOWER(nombre) = LOWER(?)";
        $params = [$idGrado, $nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_materia <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(int $idGrado, string $clave, string $nombre, int $activo = 1): int
    {
        $this->db->query(
            "INSERT INTO materias (id_grado, clave, nombre, activo) VALUES (?, ?, ?, ?)",
            [$idGrado, $clave, $nombre, $activo ? 1 : 0]
        );
        return (int) $this->db->insertID();
    }

    public function update(int $id, int $idGrado, string $clave, string $nombre, int $activo): bool
    {
        return (bool) $this->db->query(
            "UPDATE materias SET id_grado = ?, clave = ?, nombre = ?, activo = ? WHERE id_materia = ?",
            [$idGrado, $clave, $nombre, $activo ? 1 : 0, $id]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM actividades WHERE id_materia = ?",
            [$id]
        )->getRowArray();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM materias WHERE id_materia = ?", [$id]);
    }
}
