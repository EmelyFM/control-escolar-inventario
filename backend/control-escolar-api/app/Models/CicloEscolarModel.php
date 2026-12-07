<?php

declare(strict_types=1);

namespace App\Models;

use Throwable;

/**
 * Modelo de acceso a datos para ciclos escolares.
 */
final class CicloEscolarModel extends BaseSchoolModel
{
    public function getAll(): array
    {
        $sql = "SELECT
                    c.id_ciclo,
                    c.nombre,
                    c.fecha_inicio,
                    c.fecha_fin,
                    c.activo,
                    (SELECT COUNT(*) FROM inscripciones i WHERE i.id_ciclo = c.id_ciclo) AS total_inscripciones
                FROM ciclos_escolares c
                ORDER BY c.fecha_inicio DESC";
        return $this->db->query($sql)->getResultArray();
    }

    public function getActivo(): ?array
    {
        return $this->db->query(
            "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo FROM ciclos_escolares WHERE activo = 1 LIMIT 1"
        )->getRowArray() ?: null;
    }

    public function getPrevioAlActivo(): ?array
    {
        $activo = $this->getActivo();
        if (!$activo) {
            return null;
        }

        $row = $this->db->query(
            "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo
             FROM ciclos_escolares
             WHERE id_ciclo <> ?
               AND fecha_inicio < ?
             ORDER BY fecha_inicio DESC, id_ciclo DESC
             LIMIT 1",
            [(int) $activo['id_ciclo'], $activo['fecha_inicio']]
        )->getRowArray();

        if ($row) {
            return $row;
        }

        return $this->db->query(
            "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo
             FROM ciclos_escolares
             WHERE id_ciclo <> ?
             ORDER BY fecha_inicio DESC, id_ciclo DESC
             LIMIT 1",
            [(int) $activo['id_ciclo']]
        )->getRowArray() ?: null;
    }

    public function findById(int $id): ?array
    {
        return $this->db->query(
            "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo FROM ciclos_escolares WHERE id_ciclo = ? LIMIT 1",
            [$id]
        )->getRowArray() ?: null;
    }

    public function existsNombre(string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM ciclos_escolares WHERE LOWER(nombre) = LOWER(?)";
        $params = [$nombre];

        if ($excludeId !== null) {
            $sql .= " AND id_ciclo <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(string $nombre, string $fechaInicio, string $fechaFin, int $activo = 0): int
    {
        $this->db->transStart();
        try {
            if ($activo === 1) {
                $this->db->query("UPDATE ciclos_escolares SET activo = 0 WHERE activo = 1");
            }

            $this->db->query(
                "INSERT INTO ciclos_escolares (nombre, fecha_inicio, fecha_fin, activo)
                 VALUES (?, ?, ?, ?)",
                [$nombre, $fechaInicio, $fechaFin, $activo ? 1 : 0]
            );
            $id = (int) $this->db->insertID();
            $this->db->transComplete();
            return $id;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function update(int $id, string $nombre, string $fechaInicio, string $fechaFin, int $activo): bool
    {
        $this->db->transStart();
        try {
            if ($activo === 1) {
                $this->db->query("UPDATE ciclos_escolares SET activo = 0 WHERE activo = 1 AND id_ciclo <> ?", [$id]);
            }

            $ok = (bool) $this->db->query(
                "UPDATE ciclos_escolares
                 SET nombre = ?, fecha_inicio = ?, fecha_fin = ?, activo = ?
                 WHERE id_ciclo = ?",
                [$nombre, $fechaInicio, $fechaFin, $activo ? 1 : 0, $id]
            );
            $this->db->transComplete();
            return $ok;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function activar(int $id): bool
    {
        $this->db->transStart();
        try {
            $this->db->query("UPDATE ciclos_escolares SET activo = 0 WHERE activo = 1");
            $ok = (bool) $this->db->query("UPDATE ciclos_escolares SET activo = 1 WHERE id_ciclo = ?", [$id]);
            $this->db->transComplete();
            return $ok;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM inscripciones WHERE id_ciclo = ?) +
                (SELECT COUNT(*) FROM asignaciones_docentes WHERE id_ciclo = ?) +
                (SELECT COUNT(*) FROM periodos_evaluacion WHERE id_ciclo = ?) +
                (SELECT COUNT(*) FROM incidencias WHERE id_ciclo = ?)
            ) AS total",
            [$id, $id, $id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM ciclos_escolares WHERE id_ciclo = ?", [$id]);
    }
}
