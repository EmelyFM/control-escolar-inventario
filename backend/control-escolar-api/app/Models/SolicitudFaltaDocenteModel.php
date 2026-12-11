<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de solicitudes de faltas de docentes.
 */
final class SolicitudFaltaDocenteModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT s.*,
                       CONCAT_WS(" ", d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre,
                       u.nombre_completo AS confirmado_por_nombre
                FROM solicitudes_faltas_docentes s
                INNER JOIN docentes d ON d.id_docente = s.id_docente
                LEFT JOIN usuarios u ON u.id_usuario = s.confirmado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['id_docente'])) {
            $sql .= ' AND s.id_docente = ?';
            $params[] = (int) $filters['id_docente'];
        }
        if (!empty($filters['estado'])) {
            $sql .= ' AND s.estado = ?';
            $params[] = $filters['estado'];
        }
        if (!empty($filters['anio'])) {
            $sql .= ' AND s.anio = ?';
            $params[] = (int) $filters['anio'];
        }
        if (!empty($filters['fecha_inicio'])) {
            $sql .= ' AND s.fecha_falta >= ?';
            $params[] = $filters['fecha_inicio'];
        }
        if (!empty($filters['fecha_fin'])) {
            $sql .= ' AND s.fecha_falta <= ?';
            $params[] = $filters['fecha_fin'];
        }

        $sql .= ' ORDER BY FIELD(s.estado, "PENDIENTE", "ACEPTADA", "RECHAZADA"), s.fecha_falta DESC, s.id_solicitud DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT s.*,
                       CONCAT_WS(" ", d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre,
                       u.nombre_completo AS confirmado_por_nombre
                FROM solicitudes_faltas_docentes s
                INNER JOIN docentes d ON d.id_docente = s.id_docente
                LEFT JOIN usuarios u ON u.id_usuario = s.confirmado_por
                WHERE s.id_solicitud = ?';
        $row = $this->db->query($sql, [$id])->getRowArray();

        return $row ?: null;
    }

    public function existsFechaActiva(int $idDocente, string $fechaFalta): bool
    {
        return $this->db->table('solicitudes_faltas_docentes')
            ->where('id_docente', $idDocente)
            ->where('fecha_falta', $fechaFalta)
            ->whereIn('estado', ['PENDIENTE', 'ACEPTADA'])
            ->countAllResults() > 0;
    }

    public function create(array $data): int
    {
        $this->db->table('solicitudes_faltas_docentes')->insert([
            'id_docente'        => (int) $data['id_docente'],
            'fecha_falta'       => $data['fecha_falta'],
            'anio'              => (int) $data['anio'],
            'motivo'            => $data['motivo'] ?: null,
            'estado'            => 'PENDIENTE',
            'mensaje_respuesta' => 'Su solicitud está pendiente',
        ]);

        return (int) $this->db->insertID();
    }

    public function resolver(int $id, string $estado, string $mensaje, int $idUsuario): bool
    {
        return $this->db->table('solicitudes_faltas_docentes')
            ->where('id_solicitud', $id)
            ->update([
                'estado'             => $estado,
                'mensaje_respuesta'  => $mensaje,
                'confirmado_por'     => $idUsuario,
                'fecha_confirmacion' => date('Y-m-d H:i:s'),
            ]);
    }
}
