<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de mantenimientos preventivos y correctivos de activos.
 */
final class InventarioMantenimientoModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT mt.*,
                       p.nombre AS producto_nombre, p.estatus_administrativo,
                       r.nombre_completo AS responsable_nombre,
                       u.nombre_completo AS registrado_por_nombre
                FROM inventario_mantenimientos mt
                INNER JOIN inventario_productos p ON p.id_producto = mt.id_producto
                LEFT JOIN inventario_responsables r ON r.id_responsable = mt.id_responsable
                INNER JOIN usuarios u ON u.id_usuario = mt.registrado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['id_producto'])) {
            $sql .= ' AND mt.id_producto = ?';
            $params[] = (int) $filters['id_producto'];
        }
        if (!empty($filters['tipo_mantenimiento'])) {
            $sql .= ' AND mt.tipo_mantenimiento = ?';
            $params[] = $filters['tipo_mantenimiento'];
        }
        if (!empty($filters['estado_mantenimiento'])) {
            $sql .= ' AND mt.estado_mantenimiento = ?';
            $params[] = $filters['estado_mantenimiento'];
        }

        $sql .= ' ORDER BY mt.id_mantenimiento DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('inventario_mantenimientos')
            ->where('id_mantenimiento', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_mantenimientos')->insert([
            'id_producto'          => (int) $data['id_producto'],
            'codigo_producto'      => $data['codigo_producto'],
            'descripcion_dano'     => $data['descripcion_dano'],
            'fecha_reporte'        => $data['fecha_reporte'],
            'id_responsable'       => !empty($data['id_responsable']) ? (int) $data['id_responsable'] : null,
            'tipo_mantenimiento'   => $data['tipo_mantenimiento'],
            'costo'                => number_format((float) ($data['costo'] ?? 0), 2, '.', ''),
            'estado_mantenimiento' => $data['estado_mantenimiento'],
            'fecha_finalizacion'   => $data['fecha_finalizacion'] ?: null,
            'observaciones'        => $data['observaciones'] ?: null,
            'registrado_por'       => (int) $data['registrado_por'],
        ]);

        return (int) $this->db->insertID();
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->table('inventario_mantenimientos')
            ->where('id_mantenimiento', $id)
            ->update([
                'descripcion_dano'     => $data['descripcion_dano'],
                'fecha_reporte'        => $data['fecha_reporte'],
                'id_responsable'       => !empty($data['id_responsable']) ? (int) $data['id_responsable'] : null,
                'tipo_mantenimiento'   => $data['tipo_mantenimiento'],
                'costo'                => number_format((float) ($data['costo'] ?? 0), 2, '.', ''),
                'estado_mantenimiento' => $data['estado_mantenimiento'],
                'fecha_finalizacion'   => $data['fecha_finalizacion'] ?: null,
                'observaciones'        => $data['observaciones'] ?: null,
            ]);
    }
}
