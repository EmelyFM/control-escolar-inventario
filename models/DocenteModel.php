<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para docentes y sus asignaciones titulares por ciclo (RN-02, RN-03).
 */
final class DocenteModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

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

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_docente, id_usuario, nombre, apellido_paterno, apellido_materno, activo
             FROM docentes WHERE id_docente = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $nombre, string $apellidoPaterno, string $apellidoMaterno): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO docentes (nombre, apellido_paterno, apellido_materno, activo)
             VALUES (:nombre, :apellido_paterno, :apellido_materno, 1)"
        );
        $stmt->execute([
            ':nombre'           => $nombre,
            ':apellido_paterno' => $apellidoPaterno,
            ':apellido_materno' => $apellidoMaterno,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $nombre,
        string $apellidoPaterno,
        string $apellidoMaterno,
        int $activo
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE docentes
             SET nombre = :nombre,
                 apellido_paterno = :apellido_paterno,
                 apellido_materno = :apellido_materno,
                 activo = :activo
             WHERE id_docente = :id"
        );
        return $stmt->execute([
            ':nombre'           => $nombre,
            ':apellido_paterno' => $apellidoPaterno,
            ':apellido_materno' => $apellidoMaterno,
            ':activo'           => $activo ? 1 : 0,
            ':id'               => $id,
        ]);
    }

    public function vincularUsuario(int $idDocente, int $idUsuario): bool
    {
        $stmt = $this->db->prepare("UPDATE docentes SET id_usuario = :id_usuario WHERE id_docente = :id_docente");
        return $stmt->execute([':id_usuario' => $idUsuario, ':id_docente' => $idDocente]);
    }

    public function hasDependencies(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM asignaciones_docentes WHERE id_docente = :id1) +
                (SELECT COUNT(*) FROM asistencias WHERE id_docente = :id2) +
                (SELECT COUNT(*) FROM incidencia_participantes WHERE id_docente = :id3)"
        );
        $stmt->execute([':id1' => $id, ':id2' => $id, ':id3' => $id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM docentes WHERE id_docente = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Lista las asignaciones titulares filtrables por ciclo escolar.
     */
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
            $sql .= " AND ad.id_ciclo = :id_ciclo";
            $params[':id_ciclo'] = $idCiclo;
        }
        $sql .= " ORDER BY c.fecha_inicio DESC, ad.activo DESC, gr.numero_grado ASC, g.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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
                WHERE ad.id_asignacion = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idAsignacion]);
        $row = $stmt->fetch();
        return $row ?: null;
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
                WHERE ad.id_docente = :id_docente
                  AND ad.activo = 1";
        $params = [':id_docente' => $idDocente];

        if ($idCiclo !== null) {
            $sql .= " AND ad.id_ciclo = :id_ciclo";
            $params[':id_ciclo'] = $idCiclo;
        } else {
            $sql .= " AND c.activo = 1";
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function docenteTieneGrupoActivo(int $idDocente, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM asignaciones_docentes
                WHERE id_docente = :id_docente AND id_ciclo = :id_ciclo AND activo = 1";
        $params = [':id_docente' => $idDocente, ':id_ciclo' => $idCiclo];
        if ($excludeId !== null) {
            $sql .= " AND id_asignacion <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function grupoTieneDocenteActivo(int $idGrupo, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM asignaciones_docentes
                WHERE id_grupo = :id_grupo AND id_ciclo = :id_ciclo AND activo = 1";
        $params = [':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo];
        if ($excludeId !== null) {
            $sql .= " AND id_asignacion <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function crearAsignacion(int $idDocente, int $idGrupo, int $idCiclo): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO asignaciones_docentes (id_docente, id_grupo, id_ciclo, activo)
             VALUES (:id_docente, :id_grupo, :id_ciclo, 1)"
        );
        $stmt->execute([
            ':id_docente' => $idDocente,
            ':id_grupo'   => $idGrupo,
            ':id_ciclo'   => $idCiclo,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function desactivarAsignacion(int $idAsignacion): bool
    {
        $stmt = $this->db->prepare("UPDATE asignaciones_docentes SET activo = 0 WHERE id_asignacion = :id");
        return $stmt->execute([':id' => $idAsignacion]);
    }

    public function asignacionHasDependencies(int $idAsignacion): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM actividades WHERE id_asignacion = :id");
        $stmt->execute([':id' => $idAsignacion]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function eliminarAsignacion(int $idAsignacion): bool
    {
        $stmt = $this->db->prepare("DELETE FROM asignaciones_docentes WHERE id_asignacion = :id");
        return $stmt->execute([':id' => $idAsignacion]);
    }
}
