<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para inscripciones de alumnos a grupos y ciclos (RN-04).
 */
final class InscripcionModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function getAll(?int $idCiclo = null, ?int $idGrupo = null, ?int $idGrado = null): array
    {
        $sql = "SELECT
                    i.id_inscripcion,
                    i.id_alumno,
                    i.id_grupo,
                    i.id_ciclo,
                    i.fecha_inscripcion,
                    i.estado,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    g.nombre AS grupo_nombre,
                    gr.id_grado,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                WHERE 1=1";
        $params = [];

        if ($idCiclo !== null) {
            $sql .= " AND i.id_ciclo = :id_ciclo";
            $params[':id_ciclo'] = $idCiclo;
        }
        if ($idGrupo !== null) {
            $sql .= " AND i.id_grupo = :id_grupo";
            $params[':id_grupo'] = $idGrupo;
        }
        if ($idGrado !== null) {
            $sql .= " AND gr.id_grado = :id_grado";
            $params[':id_grado'] = $idGrado;
        }
        $sql .= " ORDER BY c.fecha_inicio DESC, gr.numero_grado ASC, g.nombre ASC, a.apellido_paterno ASC, a.apellido_materno ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT
                    i.*,
                    a.curp,
                    CONCAT_WS(' ', a.nombre, a.apellido_paterno, a.apellido_materno) AS alumno_nombre,
                    g.id_grado,
                    g.nombre AS grupo_nombre,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                WHERE i.id_inscripcion = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function alumnoInscritoEnCiclo(int $idAlumno, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM inscripciones WHERE id_alumno = :id_alumno AND id_ciclo = :id_ciclo";
        $params = [':id_alumno' => $idAlumno, ':id_ciclo' => $idCiclo];

        if ($excludeId !== null) {
            $sql .= " AND id_inscripcion <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(
        int $idAlumno,
        int $idGrupo,
        int $idCiclo,
        string $fechaInscripcion,
        string $estado = 'ACTIVA'
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO inscripciones (id_alumno, id_grupo, id_ciclo, fecha_inscripcion, estado)
             VALUES (:id_alumno, :id_grupo, :id_ciclo, :fecha_inscripcion, :estado)"
        );
        $stmt->execute([
            ':id_alumno'         => $idAlumno,
            ':id_grupo'          => $idGrupo,
            ':id_ciclo'          => $idCiclo,
            ':fecha_inscripcion' => $fechaInscripcion,
            ':estado'            => $estado,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $idGrupo, string $fechaInscripcion, string $estado): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE inscripciones
             SET id_grupo = :id_grupo, fecha_inscripcion = :fecha_inscripcion, estado = :estado
             WHERE id_inscripcion = :id"
        );
        return $stmt->execute([
            ':id_grupo'          => $idGrupo,
            ':fecha_inscripcion' => $fechaInscripcion,
            ':estado'            => $estado,
            ':id'                => $id,
        ]);
    }

    public function hasDependencies(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM asistencias WHERE id_inscripcion = :id1) +
                (SELECT COUNT(*) FROM calificaciones WHERE id_inscripcion = :id2)"
        );
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM inscripciones WHERE id_inscripcion = :id");
        return $stmt->execute([':id' => $id]);
    }
}
