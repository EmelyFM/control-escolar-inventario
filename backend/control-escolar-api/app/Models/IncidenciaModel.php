<?php

declare(strict_types=1);

namespace App\Models;

use Throwable;

/**
 * Modelo de acceso a datos para incidencias escolares y sus participantes (RN-10).
 */
final class IncidenciaModel extends BaseSchoolModel
{
    public function getAll(?int $idCiclo = null, ?string $modalidad = null, ?string $estado = null): array
    {
        $clauses = ['1=1'];
        $params = [];

        if ($idCiclo !== null) {
            $clauses[] = 'inc.id_ciclo = ?';
            $params[] = $idCiclo;
        }
        if ($modalidad !== null) {
            $clauses[] = 'inc.modalidad = ?';
            $params[] = $modalidad;
        }
        if ($estado !== null) {
            $clauses[] = 'inc.estado = ?';
            $params[] = $estado;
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

        $incidencias = $this->db->query($sql, $params)->getResultArray();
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

    public function findById(int $idIncidencia): ?array
    {
        $sql = "SELECT
                    inc.*,
                    c.nombre AS ciclo_nombre,
                    u.nombre_completo AS registrado_por_nombre
                FROM incidencias inc
                INNER JOIN ciclos_escolares c ON c.id_ciclo = inc.id_ciclo
                INNER JOIN usuarios u ON u.id_usuario = inc.registrado_por
                WHERE inc.id_incidencia = ?
                LIMIT 1";

        $row = $this->db->query($sql, [$idIncidencia])->getRowArray();
        if (!$row) {
            return null;
        }

        $map = $this->getParticipantesByIncidencias([$idIncidencia]);
        $row['participantes'] = $map[$idIncidencia] ?? [];
        return $row;
    }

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

        $rows = $this->db->query($sql, $ids)->getResultArray();
        $grouped = [];

        foreach ($rows as $p) {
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

    public function create(array $data, array $participantes): int
    {
        $this->db->transStart();
        try {
            $this->db->query(
                "INSERT INTO incidencias
                    (id_ciclo, modalidad, fecha, descripcion, acuerdos, compromisos, seguimiento, estado, registrado_por)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    (int) $data['id_ciclo'],
                    $data['modalidad'],
                    $data['fecha'],
                    $data['descripcion'],
                    $data['acuerdos'],
                    $data['compromisos'],
                    $data['seguimiento'],
                    $data['estado'],
                    (int) $data['registrado_por'],
                ]
            );

            $idIncidencia = (int) $this->db->insertID();
            $this->insertParticipantes($idIncidencia, $participantes);

            $this->db->transComplete();
            return $idIncidencia;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function update(int $idIncidencia, array $data, array $participantes): bool
    {
        $this->db->transStart();
        try {
            $this->db->query(
                "UPDATE incidencias
                 SET id_ciclo = ?,
                     modalidad = ?,
                     fecha = ?,
                     descripcion = ?,
                     acuerdos = ?,
                     compromisos = ?,
                     seguimiento = ?,
                     estado = ?
                 WHERE id_incidencia = ?",
                [
                    (int) $data['id_ciclo'],
                    $data['modalidad'],
                    $data['fecha'],
                    $data['descripcion'],
                    $data['acuerdos'],
                    $data['compromisos'],
                    $data['seguimiento'],
                    $data['estado'],
                    $idIncidencia,
                ]
            );

            $this->db->query("DELETE FROM incidencia_participantes WHERE id_incidencia = ?", [$idIncidencia]);
            $this->insertParticipantes($idIncidencia, $participantes);

            $this->db->transComplete();
            return true;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function insertParticipantes(int $idIncidencia, array $participantes): void
    {
        foreach ($participantes as $p) {
            $this->db->query(
                "INSERT INTO incidencia_participantes
                    (id_incidencia, tipo_participante, id_alumno, id_docente, rol_participacion)
                 VALUES (?, ?, ?, ?, ?)",
                [
                    $idIncidencia,
                    $p['tipo_participante'],
                    $p['id_alumno'] ?? null,
                    $p['id_docente'] ?? null,
                    $p['rol_participacion'] ?? 'INVOLUCRADO',
                ]
            );
        }
    }

    public function delete(int $idIncidencia): bool
    {
        return (bool) $this->db->query("DELETE FROM incidencias WHERE id_incidencia = ?", [$idIncidencia]);
    }
}
