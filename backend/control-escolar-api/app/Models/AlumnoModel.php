<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para alumnos (RN-01, RN-02).
 */
final class AlumnoModel extends BaseSchoolModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = "SELECT
                    a.id_alumno,
                    a.curp,
                    a.nombre,
                    a.apellido_paterno,
                    a.apellido_materno,
                    CONCAT_WS(' ', a.nombre, a.apellido_paterno, a.apellido_materno) AS nombre_completo,
                    a.activo,
                    i.id_inscripcion,
                    i.estado AS estado_inscripcion,
                    gr.nombre AS grado_nombre,
                    g.nombre AS grupo_nombre
                FROM alumnos a
                LEFT JOIN ciclos_escolares c ON c.activo = 1
                LEFT JOIN inscripciones i ON i.id_alumno = a.id_alumno AND i.id_ciclo = c.id_ciclo
                LEFT JOIN grupos g ON g.id_grupo = i.id_grupo
                LEFT JOIN grados gr ON gr.id_grado = g.id_grado";

        if ($onlyActive) {
            $sql .= " WHERE a.activo = 1";
        }
        $sql .= " ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        return $this->db->query($sql)->getResultArray();
    }

    public function getByDocenteGrupoActivo(int $idDocente): array
    {
        $sql = "SELECT
                    a.id_alumno,
                    a.curp,
                    a.nombre,
                    a.apellido_paterno,
                    a.apellido_materno,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS nombre_ordenado,
                    i.id_inscripcion,
                    i.fecha_inscripcion,
                    i.estado AS estado_inscripcion,
                    gr.id_grado,
                    gr.nombre AS grado_nombre,
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    c.id_ciclo,
                    c.nombre AS ciclo_nombre
                FROM asignaciones_docentes ad
                INNER JOIN ciclos_escolares c ON c.id_ciclo = ad.id_ciclo AND c.activo = 1
                INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN inscripciones i ON i.id_grupo = ad.id_grupo AND i.id_ciclo = ad.id_ciclo AND i.estado = 'ACTIVA'
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                WHERE ad.id_docente = ?
                  AND ad.activo = 1
                ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        return $this->db->query($sql, [$idDocente])->getResultArray();
    }

    public function findById(int $id): ?array
    {
        return $this->db->query(
            "SELECT id_alumno, curp, nombre, apellido_paterno, apellido_materno, activo
             FROM alumnos WHERE id_alumno = ? LIMIT 1",
            [$id]
        )->getRowArray() ?: null;
    }

    public function findByCurp(string $curp): ?array
    {
        return $this->db->query(
            "SELECT id_alumno, curp, nombre, apellido_paterno, apellido_materno, activo
             FROM alumnos WHERE UPPER(curp) = UPPER(?) LIMIT 1",
            [$curp]
        )->getRowArray() ?: null;
    }

    public function activarSiInactivo(int $id): void
    {
        $this->db->query("UPDATE alumnos SET activo = 1 WHERE id_alumno = ? AND activo = 0", [$id]);
    }

    public function existsCurp(string $curp, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM alumnos WHERE UPPER(curp) = UPPER(?)";
        $params = [$curp];

        if ($excludeId !== null) {
            $sql .= " AND id_alumno <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(string $curp, string $nombre, string $apellidoPaterno, string $apellidoMaterno): int
    {
        $this->db->query(
            "INSERT INTO alumnos (curp, nombre, apellido_paterno, apellido_materno, activo)
             VALUES (?, ?, ?, ?, 1)",
            [strtoupper($curp), $nombre, $apellidoPaterno, $apellidoMaterno]
        );
        return (int) $this->db->insertID();
    }

    public function update(
        int $id,
        string $curp,
        string $nombre,
        string $apellidoPaterno,
        string $apellidoMaterno,
        int $activo
    ): bool {
        return (bool) $this->db->query(
            "UPDATE alumnos
             SET curp = ?,
                 nombre = ?,
                 apellido_paterno = ?,
                 apellido_materno = ?,
                 activo = ?
             WHERE id_alumno = ?",
            [strtoupper($curp), $nombre, $apellidoPaterno, $apellidoMaterno, $activo ? 1 : 0, $id]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM inscripciones WHERE id_alumno = ?) +
                (SELECT COUNT(*) FROM incidencia_participantes WHERE id_alumno = ?)
            ) AS total",
            [$id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM alumnos WHERE id_alumno = ?", [$id]);
    }
}
