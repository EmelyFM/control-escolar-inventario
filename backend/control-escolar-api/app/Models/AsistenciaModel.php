<?php

declare(strict_types=1);

namespace App\Models;

use Throwable;

/**
 * Modelo de acceso a datos para pase de lista, asistencias y justificaciones (RN-07, RN-08).
 */
final class AsistenciaModel extends BaseSchoolModel
{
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
                LEFT JOIN asistencias asist ON asist.id_inscripcion = i.id_inscripcion AND asist.fecha = ?
                WHERE i.id_grupo = ?
                  AND i.id_ciclo = ?
                  AND i.estado = 'ACTIVA'
                ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        return $this->db->query($sql, [$fecha, $idGrupo, $idCiclo])->getResultArray();
    }

    public function grupoTieneListaEnFecha(int $idGrupo, int $idCiclo, string $fecha): bool
    {
        $sql = "SELECT 1 AS found
                FROM asistencias asist
                INNER JOIN inscripciones i ON i.id_inscripcion = asist.id_inscripcion
                WHERE i.id_grupo = ?
                  AND i.id_ciclo = ?
                  AND asist.fecha = ?
                LIMIT 1";

        return (bool) $this->db->query($sql, [$idGrupo, $idCiclo, $fecha])->getRowArray();
    }

    public function getInscripcionesActivasIdsPorGrupo(int $idGrupo, int $idCiclo): array
    {
        $sql = "SELECT i.id_inscripcion
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                WHERE i.id_grupo = ?
                  AND i.id_ciclo = ?
                  AND i.estado = 'ACTIVA'";

        $rows = $this->db->query($sql, [$idGrupo, $idCiclo])->getResultArray();
        return array_map(static fn (array $r): int => (int) $r['id_inscripcion'], $rows);
    }

    public function contarRetardosAcumulados(int $idInscripcion): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM asistencias
             WHERE id_inscripcion = ?
               AND estado = 'RETARDO'
               AND id_asistencia > COALESCE((
                   SELECT MAX(id_asistencia)
                   FROM asistencias
                   WHERE id_inscripcion = ?
                     AND estado = 'FALTA'
                     AND motivo_justificacion = 'Falta automática por acumulación de 3 retardos'
               ), 0)",
            [$idInscripcion, $idInscripcion]
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array{guardados: int, convertidos_falta: int}
     */
    public function registrarPaseLista(int $idDocente, string $fecha, array $registros): array
    {
        $this->db->transStart();
        try {
            $count = 0;
            $convertidos = 0;
            foreach ($registros as $item) {
                $idInscripcion = (int) $item['id_inscripcion'];
                $estado = (string) $item['estado'];
                $motivoAuto = null;

                if ($estado === 'RETARDO' && $this->contarRetardosAcumulados($idInscripcion) >= 2) {
                    $estado = 'FALTA';
                    $motivoAuto = 'Falta automática por acumulación de 3 retardos';
                    $convertidos++;
                }

                $this->db->query(
                    "INSERT INTO asistencias (id_inscripcion, id_docente, fecha, estado, bloqueada, motivo_justificacion)
                     VALUES (?, ?, ?, ?, 1, ?)",
                    [$idInscripcion, $idDocente, $fecha, $estado, $motivoAuto]
                );
                $count++;
            }
            $this->db->transComplete();
            return ['guardados' => $count, 'convertidos_falta' => $convertidos];
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function buildWhereFilters(array $filters): array
    {
        $clauses = ['1=1'];
        $params = [];

        if (!empty($filters['id_ciclo'])) {
            $clauses[] = 'i.id_ciclo = ?';
            $params[] = (int) $filters['id_ciclo'];
        }
        if (!empty($filters['id_grupo'])) {
            $clauses[] = 'i.id_grupo = ?';
            $params[] = (int) $filters['id_grupo'];
        }
        if (!empty($filters['id_alumno'])) {
            $clauses[] = 'i.id_alumno = ?';
            $params[] = (int) $filters['id_alumno'];
        }
        if (!empty($filters['fecha'])) {
            $clauses[] = 'asist.fecha = ?';
            $params[] = (string) $filters['fecha'];
        }
        if (!empty($filters['mes'])) {
            $clauses[] = "DATE_FORMAT(asist.fecha, '%Y-%m') = ?";
            $params[] = (string) $filters['mes'];
        }
        if (!empty($filters['estado'])) {
            $clauses[] = 'asist.estado = ?';
            $params[] = (string) $filters['estado'];
        }
        if (!empty($filters['docente_grupo_id']) && !empty($filters['docente_ciclo_id'])) {
            $clauses[] = 'i.id_grupo = ? AND i.id_ciclo = ?';
            $params[] = (int) $filters['docente_grupo_id'];
            $params[] = (int) $filters['docente_ciclo_id'];
        }

        return [implode(' AND ', $clauses), $params];
    }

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

        return $this->db->query($sql, $params)->getResultArray();
    }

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

        $row = $this->db->query($sql, $params)->getRowArray();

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
        return $this->db->query(
            "SELECT id_asistencia, id_inscripcion, id_docente, fecha, estado, bloqueada, motivo_justificacion
             FROM asistencias WHERE id_asistencia = ? LIMIT 1",
            [$idAsistencia]
        )->getRowArray() ?: null;
    }

    public function justificarFalta(int $idAsistencia, string $motivo, int $idAdmin): bool
    {
        $sql = "UPDATE asistencias
                SET estado = 'JUSTIFICADA',
                    motivo_justificacion = ?,
                    justificada_por = ?,
                    fecha_justificacion = NOW()
                WHERE id_asistencia = ?
                  AND estado IN ('FALTA', 'RETARDO')";

        $this->db->query($sql, [$motivo, $idAdmin, $idAsistencia]);
        return $this->db->affectedRows() > 0;
    }

    public function findInscripcionYDocentePorCurp(string $curp, int $idCiclo): ?array
    {
        $sql = "SELECT
                    i.id_inscripcion,
                    i.id_grupo,
                    ad.id_docente
                FROM alumnos a
                INNER JOIN inscripciones i ON i.id_alumno = a.id_alumno AND i.id_ciclo = ? AND i.estado = 'ACTIVA'
                LEFT JOIN asignaciones_docentes ad ON ad.id_grupo = i.id_grupo AND ad.id_ciclo = i.id_ciclo AND ad.activo = 1
                WHERE UPPER(a.curp) = UPPER(?)
                  AND a.activo = 1
                LIMIT 1";

        return $this->db->query($sql, [$idCiclo, $curp])->getRowArray() ?: null;
    }

    public function existeRegistro(int $idInscripcion, string $fecha): bool
    {
        return (bool) $this->db->query(
            "SELECT 1 AS found FROM asistencias WHERE id_inscripcion = ? AND fecha = ? LIMIT 1",
            [$idInscripcion, $fecha]
        )->getRowArray();
    }

    public function insertarIndividual(
        int $idInscripcion,
        int $idDocente,
        string $fecha,
        string $estado,
        ?string $motivo = null,
        ?int $justificadaPor = null
    ): int {
        if ($estado === 'RETARDO' && $justificadaPor === null && $this->contarRetardosAcumulados($idInscripcion) >= 2) {
            $estado = 'FALTA';
            $motivo = 'Falta automática por acumulación de 3 retardos';
        }

        $sql = "INSERT INTO asistencias
                    (id_inscripcion, id_docente, fecha, estado, bloqueada, motivo_justificacion, justificada_por, fecha_justificacion)
                VALUES
                    (?, ?, ?, ?, 1, ?, ?, ?)";

        $this->db->query($sql, [
            $idInscripcion,
            $idDocente,
            $fecha,
            $estado,
            $motivo,
            $justificadaPor,
            $justificadaPor !== null ? date('Y-m-d H:i:s') : null,
        ]);
        return (int) $this->db->insertID();
    }
}
