<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para docentes y sus asignaciones titulares por ciclo (RN-02, RN-03).
 */
final class DocenteModel extends BaseSchoolModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = "SELECT
                    d.id_docente,
                    d.id_usuario,
                    d.nombre,
                    d.apellido_paterno,
                    d.apellido_materno,
                    CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS nombre_completo,
                    d.activo,
                    u.username,
                    u.activo AS usuario_activo,
                    ad.id_asignacion,
                    gr.nombre AS grado_actual,
                    g.nombre AS grupo_actual
                FROM docentes d
                LEFT JOIN usuarios u ON u.id_usuario = d.id_usuario
                LEFT JOIN ciclos_escolares c ON c.activo = 1
                LEFT JOIN asignaciones_docentes ad ON ad.id_docente = d.id_docente AND ad.id_ciclo = c.id_ciclo AND ad.activo = 1
                LEFT JOIN grupos g ON g.id_grupo = ad.id_grupo
                LEFT JOIN grados gr ON gr.id_grado = g.id_grado";

        if ($onlyActive) {
            $sql .= " WHERE d.activo = 1";
        }
        $sql .= " ORDER BY d.apellido_paterno ASC, d.apellido_materno ASC, d.nombre ASC";

        return $this->db->query($sql)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        return $this->db->query(
            "SELECT id_docente, id_usuario, nombre, apellido_paterno, apellido_materno, activo
             FROM docentes WHERE id_docente = ? LIMIT 1",
            [$id]
        )->getRowArray() ?: null;
    }

    public function create(string $nombre, string $apellidoPaterno, string $apellidoMaterno): int
    {
        $this->db->query(
            "INSERT INTO docentes (nombre, apellido_paterno, apellido_materno, activo)
             VALUES (?, ?, ?, 1)",
            [$nombre, $apellidoPaterno, $apellidoMaterno]
        );
        return (int) $this->db->insertID();
    }

    public function update(
        int $id,
        string $nombre,
        string $apellidoPaterno,
        string $apellidoMaterno,
        int $activo
    ): bool {
        return (bool) $this->db->query(
            "UPDATE docentes
             SET nombre = ?,
                 apellido_paterno = ?,
                 apellido_materno = ?,
                 activo = ?
             WHERE id_docente = ?",
            [$nombre, $apellidoPaterno, $apellidoMaterno, $activo ? 1 : 0, $id]
        );
    }

    public function vincularUsuario(int $idDocente, int $idUsuario): bool
    {
        return (bool) $this->db->query(
            "UPDATE docentes SET id_usuario = ? WHERE id_docente = ?",
            [$idUsuario, $idDocente]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM asignaciones_docentes WHERE id_docente = ?) +
                (SELECT COUNT(*) FROM asistencias WHERE id_docente = ?) +
                (SELECT COUNT(*) FROM incidencia_participantes WHERE id_docente = ?)
            ) AS total",
            [$id, $id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM docentes WHERE id_docente = ?", [$id]);
    }

    public function getAsignaciones(?int $idCiclo = null): array
    {
        $sql = "SELECT
                    ad.id_asignacion,
                    ad.id_docente,
                    ad.id_grupo,
                    ad.id_ciclo,
                    ad.activo,
                    ad.created_at,
                    CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre,
                    g.nombre AS grupo_nombre,
                    gr.id_grado,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre,
                    c.activo AS ciclo_activo
                FROM asignaciones_docentes ad
                INNER JOIN docentes d ON d.id_docente = ad.id_docente
                INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = ad.id_ciclo
                WHERE 1=1";
        $params = [];

        if ($idCiclo !== null) {
            $sql .= " AND ad.id_ciclo = ?";
            $params[] = $idCiclo;
        }
        $sql .= " ORDER BY c.fecha_inicio DESC, ad.activo DESC, gr.numero_grado ASC, g.nombre ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findAsignacionById(int $idAsignacion): ?array
    {
        $sql = "SELECT
                    ad.*,
                    g.id_grado,
                    g.nombre AS grupo_nombre,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM asignaciones_docentes ad
                INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = ad.id_ciclo
                WHERE ad.id_asignacion = ?
                LIMIT 1";
        return $this->db->query($sql, [$idAsignacion])->getRowArray() ?: null;
    }

    public function getAsignacionActivaByDocente(int $idDocente, ?int $idCiclo = null): ?array
    {
        $sql = "SELECT
                    ad.id_asignacion,
                    ad.id_docente,
                    ad.id_grupo,
                    ad.id_ciclo,
                    g.id_grado,
                    g.nombre AS grupo_nombre,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM asignaciones_docentes ad
                INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = ad.id_ciclo
                WHERE ad.id_docente = ?
                  AND ad.activo = 1";
        $params = [$idDocente];

        if ($idCiclo !== null) {
            $sql .= " AND ad.id_ciclo = ?";
            $params[] = $idCiclo;
        } else {
            $sql .= " AND c.activo = 1";
        }
        $sql .= " LIMIT 1";

        return $this->db->query($sql, $params)->getRowArray() ?: null;
    }

    public function docenteTieneGrupoActivo(int $idDocente, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM asignaciones_docentes
                WHERE id_docente = ? AND id_ciclo = ? AND activo = 1";
        $params = [$idDocente, $idCiclo];
        if ($excludeId !== null) {
            $sql .= " AND id_asignacion <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function grupoTieneDocenteActivo(int $idGrupo, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM asignaciones_docentes
                WHERE id_grupo = ? AND id_ciclo = ? AND activo = 1";
        $params = [$idGrupo, $idCiclo];
        if ($excludeId !== null) {
            $sql .= " AND id_asignacion <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function crearAsignacion(int $idDocente, int $idGrupo, int $idCiclo): int
    {
        $this->db->query(
            "INSERT INTO asignaciones_docentes (id_docente, id_grupo, id_ciclo, activo)
             VALUES (?, ?, ?, 1)",
            [$idDocente, $idGrupo, $idCiclo]
        );
        return (int) $this->db->insertID();
    }

    public function desactivarAsignacion(int $idAsignacion): bool
    {
        return (bool) $this->db->query("UPDATE asignaciones_docentes SET activo = 0 WHERE id_asignacion = ?", [$idAsignacion]);
    }

    public function asignacionHasDependencies(int $idAsignacion): bool
    {
        $row = $this->db->query("SELECT COUNT(*) AS total FROM actividades WHERE id_asignacion = ?", [$idAsignacion])->getRowArray();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function eliminarAsignacion(int $idAsignacion): bool
    {
        return (bool) $this->db->query("DELETE FROM asignaciones_docentes WHERE id_asignacion = ?", [$idAsignacion]);
    }
}
