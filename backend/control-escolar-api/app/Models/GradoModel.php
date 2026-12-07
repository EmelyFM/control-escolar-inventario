<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para el catálogo de grados académicos.
 */
final class GradoModel extends BaseSchoolModel
{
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

        return $this->db->query($sql)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        return $this->db->query(
            "SELECT id_grado, numero_grado, nombre, activo FROM grados WHERE id_grado = ? LIMIT 1",
            [$id]
        )->getRowArray() ?: null;
    }

    public function existsByNumeroOrNombre(int $numero, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM grados WHERE (numero_grado = ? OR LOWER(nombre) = LOWER(?))";
        $params = [$numero, $nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_grado <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(int $numero, string $nombre, int $activo = 1): int
    {
        $this->db->query(
            "INSERT INTO grados (numero_grado, nombre, activo) VALUES (?, ?, ?)",
            [$numero, $nombre, $activo ? 1 : 0]
        );
        return (int) $this->db->insertID();
    }

    public function update(int $id, int $numero, string $nombre, int $activo): bool
    {
        return (bool) $this->db->query(
            "UPDATE grados SET numero_grado = ?, nombre = ?, activo = ? WHERE id_grado = ?",
            [$numero, $nombre, $activo ? 1 : 0, $id]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM grupos WHERE id_grado = ?) +
                (SELECT COUNT(*) FROM materias WHERE id_grado = ?)
            ) AS total",
            [$id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM grados WHERE id_grado = ?", [$id]);
    }
}
