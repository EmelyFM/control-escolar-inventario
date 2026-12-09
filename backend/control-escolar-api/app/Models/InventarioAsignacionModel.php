<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de asignaciones históricas de artículos a responsables.
 */
final class InventarioAsignacionModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT a.*,
                       p.codigo AS producto_codigo, p.nombre AS producto_nombre, p.estatus_administrativo,
                       r.nombre_completo AS responsable_nombre, r.departamento, r.cargo, r.estado AS responsable_estado,
                       u.nombre_completo AS asignado_por_nombre
                FROM inventario_asignaciones a
                INNER JOIN inventario_productos p ON p.id_producto = a.id_producto
                INNER JOIN inventario_responsables r ON r.id_responsable = a.id_responsable
                INNER JOIN usuarios u ON u.id_usuario = a.asignado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['id_producto'])) {
            $sql .= ' AND a.id_producto = ?';
            $params[] = (int) $filters['id_producto'];
        }
        if (!empty($filters['id_responsable'])) {
            $sql .= ' AND a.id_responsable = ?';
            $params[] = (int) $filters['id_responsable'];
        }
        if (isset($filters['activa']) && $filters['activa'] !== '') {
            $sql .= ' AND a.activa = ?';
            $params[] = (int) $filters['activa'];
        }

        $sql .= ' ORDER BY a.id_asignacion DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function cerrarActivasDeProducto(int $idProducto, string $fechaFin): void
    {
        $this->db->table('inventario_asignaciones')
            ->where('id_producto', $idProducto)
            ->where('activa', 1)
            ->update([
                'activa'    => 0,
                'fecha_fin' => $fechaFin,
            ]);
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_asignaciones')->insert([
            'id_producto'      => (int) $data['id_producto'],
            'id_responsable'   => (int) $data['id_responsable'],
            'fecha_asignacion' => $data['fecha_asignacion'] ?? date('Y-m-d H:i:s'),
            'fecha_fin'        => null,
            'activa'           => 1,
            'motivo'           => $data['motivo'] ?: null,
            'observaciones'    => $data['observaciones'] ?: null,
            'asignado_por'     => (int) $data['asignado_por'],
        ]);

        return (int) $this->db->insertID();
    }
}
