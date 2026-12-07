<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para el catálogo de grupos escolares.
 */
final class GrupoModel extends BaseSchoolModel
{
    public function getAll(?int $idGrado = null, bool $onlyActive = false): array
    {
        $sql = "SELECT
                    g.id_grupo,
                    g.id_grado,
                    g.nombre,
                    g.activo,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    (
                        SELECT COUNT(*)
                        FROM inscripciones i
                        INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo AND c.activo = 1
                        WHERE i.id_grupo = g.id_grupo AND i.estado = 'ACTIVA'
                    ) AS total_alumnos
                FROM grupos g
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                WHERE 1=1";
        $params = [];

        if ($idGrado !== null) {
            $sql .= " AND g.id_grado = ?";
            $params[] = $idGrado;
        }
        if ($onlyActive) {
            $sql .= " AND g.activo = 1";
        }
        $sql .= " ORDER BY gr.numero_grado ASC, g.nombre ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT g.id_grupo, g.id_grado, g.nombre, g.activo, gr.numero_grado, gr.nombre AS grado_nombre
                FROM grupos g
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                WHERE g.id_grupo = ?
                LIMIT 1";
        return $this->db->query($sql, [$id])->getRowArray() ?: null;
    }

    public function findByNumeroGradoYNombre(int $numeroGrado, string $nombreGrupo): ?array
    {
        $sql = "SELECT g.id_grupo, g.id_grado, g.nombre, g.activo, gr.numero_grado, gr.nombre AS grado_nombre
                FROM grupos g
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                WHERE gr.numero_grado = ?
                  AND UPPER(g.nombre) = UPPER(?)
                  AND g.activo = 1
                LIMIT 1";
        return $this->db->query($sql, [$numeroGrado, $nombreGrupo])->getRowArray() ?: null;
    }

    public function existsInGrado(int $idGrado, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM grupos WHERE id_grado = ? AND UPPER(nombre) = UPPER(?)";
        $params = [$idGrado, $nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_grupo <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(int $idGrado, string $nombre, int $activo = 1): int
    {
        $this->db->query(
            "INSERT INTO grupos (id_grado, nombre, activo) VALUES (?, ?, ?)",
            [$idGrado, $nombre, $activo ? 1 : 0]
        );
        return (int) $this->db->insertID();
    }

    public function update(int $id, int $idGrado, string $nombre, int $activo): bool
    {
        return (bool) $this->db->query(
            "UPDATE grupos SET id_grado = ?, nombre = ?, activo = ? WHERE id_grupo = ?",
            [$idGrado, $nombre, $activo ? 1 : 0, $id]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM inscripciones WHERE id_grupo = ?) +
                (SELECT COUNT(*) FROM asignaciones_docentes WHERE id_grupo = ?)
            ) AS total",
            [$id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM grupos WHERE id_grupo = ?", [$id]);
    }
}
