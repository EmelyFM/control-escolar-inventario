<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para pase de lista, asistencias y justificaciones (RN-07, RN-08).
 */
final class AsistenciaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Lista los alumnos activos de un grupo en un ciclo junto con su estado de asistencia en una fecha.
     */
    public function getListaGrupoConEstadoFecha(int $idGrupo, int $idCiclo, string $fecha): array
    {
        $sql = "SELECT
                    i.id_inscripcion,
                    a.id_alumno,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    asist.id_asistencia,
                    asist.estado,
                    asist.bloqueada,
                    asist.motivo_justificacion
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                LEFT JOIN asistencias asist ON asist.id_inscripcion = i.id_inscripcion AND asist.fecha = :fecha
                WHERE i.id_grupo = :id_grupo
                  AND i.id_ciclo = :id_ciclo
                  AND i.estado = 'ACTIVA'
                ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':fecha'    => $fecha,
            ':id_grupo' => $idGrupo,
            ':id_ciclo' => $idCiclo,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Verifica si ya se registró el pase de lista para un grupo y ciclo en la fecha indicada.
     */
    public function grupoTieneListaEnFecha(int $idGrupo, int $idCiclo, string $fecha): bool
    {
        $sql = "SELECT 1
                FROM asistencias asist
                INNER JOIN inscripciones i ON i.id_inscripcion = asist.id_inscripcion
                WHERE i.id_grupo = :id_grupo
                  AND i.id_ciclo = :id_ciclo
                  AND asist.fecha = :fecha
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_grupo' => $idGrupo,
            ':id_ciclo' => $idCiclo,
            ':fecha'    => $fecha,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Obtiene los IDs de inscripciones activas de un grupo en un ciclo.
     */
    public function getInscripcionesActivasIdsPorGrupo(int $idGrupo, int $idCiclo): array
    {
        $sql = "SELECT i.id_inscripcion
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                WHERE i.id_grupo = :id_grupo
                  AND i.id_ciclo = :id_ciclo
                  AND i.estado = 'ACTIVA'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Registra en una transacción el pase de lista diario dejando los registros bloqueados (RN-07).
     */
    public function registrarPaseLista(int $idDocente, string $fecha, array $registros): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO asistencias (id_inscripcion, id_docente, fecha, estado, bloqueada)
                 VALUES (:id_inscripcion, :id_docente, :fecha, :estado, 1)"
            );

            $count = 0;
            foreach ($registros as $item) {
                $stmt->execute([
                    ':id_inscripcion' => (int) $item['id_inscripcion'],
                    ':id_docente'     => $idDocente,
                    ':fecha'          => $fecha,
                    ':estado'         => $item['estado'],
                ]);
                $count++;
            }

            $this->db->commit();
            return $count;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Construye cláusula WHERE y parámetros compartidos para consultas y resúmenes.
     */
    private function buildWhereFilters(array $filters): array
    {
        $clauses = ['1=1'];
        $params = [];

        if (!empty($filters['id_ciclo'])) {
            $clauses[] = 'i.id_ciclo = :id_ciclo';
            $params[':id_ciclo'] = (int) $filters['id_ciclo'];
        }
        if (!empty($filters['id_grupo'])) {
            $clauses[] = 'i.id_grupo = :id_grupo';
            $params[':id_grupo'] = (int) $filters['id_grupo'];
        }
        if (!empty($filters['id_alumno'])) {
            $clauses[] = 'i.id_alumno = :id_alumno';
            $params[':id_alumno'] = (int) $filters['id_alumno'];
        }
        if (!empty($filters['fecha'])) {
            $clauses[] = 'asist.fecha = :fecha';
            $params[':fecha'] = (string) $filters['fecha'];
        }
        if (!empty($filters['mes'])) {
            $clauses[] = "DATE_FORMAT(asist.fecha, '%Y-%m') = :mes";
            $params[':mes'] = (string) $filters['mes'];
        }
        if (!empty($filters['estado'])) {
            $clauses[] = 'asist.estado = :estado';
            $params[':estado'] = (string) $filters['estado'];
        }
        if (!empty($filters['docente_grupo_id']) && !empty($filters['docente_ciclo_id'])) {
            $clauses[] = 'i.id_grupo = :doc_grupo AND i.id_ciclo = :doc_ciclo';
            $params[':doc_grupo'] = (int) $filters['docente_grupo_id'];
            $params[':doc_ciclo'] = (int) $filters['docente_ciclo_id'];
        }

        return [implode(' AND ', $clauses), $params];
    }

    /**
     * Consulta asistencias aplicando filtros por ciclo, grupo, alumno, fecha, mes y estado.
     */
    public function getAsistenciasFiltradas(array $filters): array
    {
        [$whereSql, $params] = $this->buildWhereFilters($filters);

        $sql = "SELECT
                    asist.id_asistencia,
                    asist.id_inscripcion,
                    asist.fecha,
                    asist.estado,
                    asist.bloqueada,
                    asist.motivo_justificacion,
                    asist.fecha_justificacion,
                    a.id_alumno,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    gr.nombre AS grado_nombre,
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    c.id_ciclo,
                    c.nombre AS ciclo_nombre,
                    CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre,
                    u.nombre_completo AS justificada_por_nombre
                FROM asistencias asist
                INNER JOIN inscripciones i ON i.id_inscripcion = asist.id_inscripcion
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                INNER JOIN docentes d ON d.id_docente = asist.id_docente
                LEFT JOIN usuarios u ON u.id_usuario = asist.justificada_por
                WHERE {$whereSql}
                ORDER BY asist.fecha DESC, gr.numero_grado ASC, g.nombre ASC, a.apellido_paterno ASC, a.apellido_materno ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene conteos reales agregados de asistencias para las tarjetas de resumen.
     */
    public function getResumenAsistencias(array $filters): array
    {
        [$whereSql, $params] = $this->buildWhereFilters($filters);

        $sql = "SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(asist.estado = 'ASISTENCIA'), 0) AS asistencias,
                    COALESCE(SUM(asist.estado = 'FALTA'), 0) AS faltas,
                    COALESCE(SUM(asist.estado = 'RETARDO'), 0) AS retardos,
                    COALESCE(SUM(asist.estado = 'JUSTIFICADA'), 0) AS justificadas
                FROM asistencias asist
                INNER JOIN inscripciones i ON i.id_inscripcion = asist.id_inscripcion
                WHERE {$whereSql}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return [
            'total'        => (int) ($row['total'] ?? 0),
            'asistencias'  => (int) ($row['asistencias'] ?? 0),
            'faltas'       => (int) ($row['faltas'] ?? 0),
            'retardos'     => (int) ($row['retardos'] ?? 0),
            'justificadas' => (int) ($row['justificadas'] ?? 0),
        ];
    }

    public function findById(int $idAsistencia): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_asistencia, id_inscripcion, id_docente, fecha, estado, bloqueada, motivo_justificacion
             FROM asistencias WHERE id_asistencia = :id LIMIT 1"
        );
        $stmt->execute([':id' => $idAsistencia]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Justifica una falta registrada (exclusivo de administrador, RN-08).
     */
    public function justificarFalta(int $idAsistencia, string $motivo, int $idAdmin): bool
    {
        $sql = "UPDATE asistencias
                SET estado = 'JUSTIFICADA',
                    motivo_justificacion = :motivo,
                    justificada_por = :admin,
                    fecha_justificacion = NOW()
                WHERE id_asistencia = :id
                  AND estado = 'FALTA'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':motivo' => $motivo,
            ':admin'  => $idAdmin,
            ':id'     => $idAsistencia,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Localiza inscripción activa y docente titular activo para una CURP en un ciclo escolar.
     */
    public function findInscripcionYDocentePorCurp(string $curp, int $idCiclo): ?array
    {
        $sql = "SELECT
                    i.id_inscripcion,
                    i.id_grupo,
                    ad.id_docente
                FROM alumnos a
                INNER JOIN inscripciones i ON i.id_alumno = a.id_alumno AND i.id_ciclo = :id_ciclo AND i.estado = 'ACTIVA'
                LEFT JOIN asignaciones_docentes ad ON ad.id_grupo = i.id_grupo AND ad.id_ciclo = i.id_ciclo AND ad.activo = 1
                WHERE UPPER(a.curp) = UPPER(:curp)
                  AND a.activo = 1
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':curp' => $curp, ':id_ciclo' => $idCiclo]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existeRegistro(int $idInscripcion, string $fecha): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM asistencias WHERE id_inscripcion = :id_inscripcion AND fecha = :fecha LIMIT 1"
        );
        $stmt->execute([':id_inscripcion' => $idInscripcion, ':fecha' => $fecha]);
        return (bool) $stmt->fetchColumn();
    }

    public function insertarIndividual(
        int $idInscripcion,
        int $idDocente,
        string $fecha,
        string $estado,
        ?string $motivo = null,
        ?int $justificadaPor = null
    ): int {
        $sql = "INSERT INTO asistencias
                    (id_inscripcion, id_docente, fecha, estado, bloqueada, motivo_justificacion, justificada_por, fecha_justificacion)
                VALUES
                    (:id_inscripcion, :id_docente, :fecha, :estado, 1, :motivo, :justificada_por, :fecha_just)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_inscripcion'  => $idInscripcion,
            ':id_docente'      => $idDocente,
            ':fecha'           => $fecha,
            ':estado'          => $estado,
            ':motivo'          => $motivo,
            ':justificada_por' => $justificadaPor,
            ':fecha_just'      => $justificadaPor !== null ? date('Y-m-d H:i:s') : null,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
