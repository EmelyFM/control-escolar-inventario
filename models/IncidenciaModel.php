<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para incidencias escolares y sus participantes (RN-10).
 */
final class IncidenciaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Lista incidencias con sus participantes filtrables por ciclo, modalidad y estado.
     */
    public function getAll(?int $idCiclo = null, ?string $modalidad = null, ?string $estado = null): array
    {
        $clauses = ['1=1'];
        $params = [];

        if ($idCiclo !== null) {
            $clauses[] = 'inc.id_ciclo = :id_ciclo';
            $params[':id_ciclo'] = $idCiclo;
        }
        if ($modalidad !== null) {
            $clauses[] = 'inc.modalidad = :modalidad';
            $params[':modalidad'] = $modalidad;
        }
        if ($estado !== null) {
            $clauses[] = 'inc.estado = :estado';
            $params[':estado'] = $estado;
        }

        $whereSql = implode(' AND ', $clauses);

        $sql = "SELECT
                    inc.id_incidencia,
                    inc.id_ciclo,
                    inc.modalidad,
                    inc.fecha,
                    inc.descripcion,
                    inc.acuerdos,
                    inc.compromisos,
                    inc.seguimiento,
                    inc.estado,
                    inc.registrado_por,
                    inc.created_at,
                    c.nombre AS ciclo_nombre,
                    u.nombre_completo AS registrado_por_nombre
                FROM incidencias inc
                INNER JOIN ciclos_escolares c ON c.id_ciclo = inc.id_ciclo
                INNER JOIN usuarios u ON u.id_usuario = inc.registrado_por
                WHERE {$whereSql}
                ORDER BY inc.fecha DESC, inc.id_incidencia DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $incidencias = $stmt->fetchAll();

        if ($incidencias === []) {
            return [];
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id_incidencia'], $incidencias);
        $mapParticipantes = $this->getParticipantesByIncidencias($ids);

        foreach ($incidencias as &$inc) {
            $id = (int) $inc['id_incidencia'];
            $inc['participantes'] = $mapParticipantes[$id] ?? [];
        }

        return $incidencias;
    }

    /**
     * Obtiene el detalle completo de una incidencia incluyendo participantes.
     */
    public function findById(int $idIncidencia): ?array
    {
        $sql = "SELECT
                    inc.*,
                    c.nombre AS ciclo_nombre,
                    u.nombre_completo AS registrado_por_nombre
                FROM incidencias inc
                INNER JOIN ciclos_escolares c ON c.id_ciclo = inc.id_ciclo
                INNER JOIN usuarios u ON u.id_usuario = inc.registrado_por
                WHERE inc.id_incidencia = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idIncidencia]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $map = $this->getParticipantesByIncidencias([$idIncidencia]);
        $row['participantes'] = $map[$idIncidencia] ?? [];
        return $row;
    }

    /**
     * Obtiene participantes agrupados por id_incidencia.
     */
    private function getParticipantesByIncidencias(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT
                    ip.id_participante,
                    ip.id_incidencia,
                    ip.tipo_participante,
                    ip.id_alumno,
                    ip.id_docente,
                    ip.rol_participacion,
                    a.curp AS alumno_curp,
                    CONCAT_WS(' ', a.nombre, a.apellido_paterno, a.apellido_materno) AS alumno_nombre,
                    CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre
                FROM incidencia_participantes ip
                LEFT JOIN alumnos a ON a.id_alumno = ip.id_alumno
                LEFT JOIN docentes d ON d.id_docente = ip.id_docente
                WHERE ip.id_incidencia IN ({$placeholders})
                ORDER BY ip.tipo_participante ASC, ip.id_participante ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);

        $grouped = [];
        foreach ($stmt->fetchAll() as $p) {
            $idInc = (int) $p['id_incidencia'];
            $nombre = $p['tipo_participante'] === 'ALUMNO'
                ? (string) $p['alumno_nombre']
                : (string) $p['docente_nombre'];
            $grouped[$idInc][] = [
                'id_participante'   => (int) $p['id_participante'],
                'tipo_participante' => $p['tipo_participante'],
                'id_alumno'         => $p['id_alumno'] !== null ? (int) $p['id_alumno'] : null,
                'id_docente'        => $p['id_docente'] !== null ? (int) $p['id_docente'] : null,
                'curp'              => $p['alumno_curp'],
                'nombre'            => $nombre,
                'rol_participacion' => $p['rol_participacion'],
            ];
        }

        return $grouped;
    }

    /**
     * Registra una incidencia y sus participantes dentro de una transacción PDO.
     */
    public function create(array $data, array $participantes): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO incidencias
                    (id_ciclo, modalidad, fecha, descripcion, acuerdos, compromisos, seguimiento, estado, registrado_por)
                 VALUES
                    (:id_ciclo, :modalidad, :fecha, :descripcion, :acuerdos, :compromisos, :seguimiento, :estado, :registrado_por)"
            );
            $stmt->execute([
                ':id_ciclo'       => (int) $data['id_ciclo'],
                ':modalidad'      => $data['modalidad'],
                ':fecha'          => $data['fecha'],
                ':descripcion'    => $data['descripcion'],
                ':acuerdos'       => $data['acuerdos'],
                ':compromisos'    => $data['compromisos'],
                ':seguimiento'    => $data['seguimiento'],
                ':estado'         => $data['estado'],
                ':registrado_por' => (int) $data['registrado_por'],
            ]);

            $idIncidencia = (int) $this->db->lastInsertId();
            $this->insertParticipantes($idIncidencia, $participantes);

            $this->db->commit();
            return $idIncidencia;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza una incidencia y reemplaza sus participantes de forma atómica.
     */
    public function update(int $idIncidencia, array $data, array $participantes): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE incidencias
                 SET id_ciclo = :id_ciclo,
                     modalidad = :modalidad,
                     fecha = :fecha,
                     descripcion = :descripcion,
                     acuerdos = :acuerdos,
                     compromisos = :compromisos,
                     seguimiento = :seguimiento,
                     estado = :estado
                 WHERE id_incidencia = :id"
            );
            $stmt->execute([
                ':id_ciclo'    => (int) $data['id_ciclo'],
                ':modalidad'   => $data['modalidad'],
                ':fecha'       => $data['fecha'],
                ':descripcion' => $data['descripcion'],
                ':acuerdos'    => $data['acuerdos'],
                ':compromisos' => $data['compromisos'],
                ':seguimiento' => $data['seguimiento'],
                ':estado'      => $data['estado'],
                ':id'          => $idIncidencia,
            ]);

            $stmtDel = $this->db->prepare("DELETE FROM incidencia_participantes WHERE id_incidencia = :id");
            $stmtDel->execute([':id' => $idIncidencia]);

            $this->insertParticipantes($idIncidencia, $participantes);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function insertParticipantes(int $idIncidencia, array $participantes): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO incidencia_participantes
                (id_incidencia, tipo_participante, id_alumno, id_docente, rol_participacion)
             VALUES
                (:id_incidencia, :tipo_participante, :id_alumno, :id_docente, :rol_participacion)"
        );

        foreach ($participantes as $p) {
            $stmt->execute([
                ':id_incidencia'     => $idIncidencia,
                ':tipo_participante' => $p['tipo_participante'],
                ':id_alumno'         => $p['id_alumno'] ?? null,
                ':id_docente'        => $p['id_docente'] ?? null,
                ':rol_participacion' => $p['rol_participacion'] ?? 'INVOLUCRADO',
            ]);
        }
    }

    public function delete(int $idIncidencia): bool
    {
        $stmt = $this->db->prepare("DELETE FROM incidencias WHERE id_incidencia = :id");
        return $stmt->execute([':id' => $idIncidencia]);
    }
}
