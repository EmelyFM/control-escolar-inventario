<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo del historial inmutable de movimientos de inventario.
 */
final class InventarioMovimientoModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT m.*,
                       p.nombre AS producto_nombre,
                       c.nombre AS categoria_nombre,
                       u.nombre_completo AS usuario_nombre
                FROM inventario_movimientos m
                INNER JOIN inventario_productos p ON p.id_producto = m.id_producto
                INNER JOIN inventario_categorias c ON c.id_categoria = p.id_categoria
                INNER JOIN usuarios u ON u.id_usuario = m.realizado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['id_producto'])) {
            $sql .= ' AND m.id_producto = ?';
            $params[] = (int) $filters['id_producto'];
        }
        if (!empty($filters['tipo_movimiento'])) {
            $sql .= ' AND m.tipo_movimiento = ?';
            $params[] = $filters['tipo_movimiento'];
        }
        if (!empty($filters['fecha_inicio'])) {
            $sql .= ' AND DATE(m.fecha_movimiento) >= ?';
            $params[] = $filters['fecha_inicio'];
        }
        if (!empty($filters['fecha_fin'])) {
            $sql .= ' AND DATE(m.fecha_movimiento) <= ?';
            $params[] = $filters['fecha_fin'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $sql .= ' AND (m.codigo_producto LIKE ? OR p.nombre LIKE ? OR m.motivo LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql .= ' ORDER BY m.id_movimiento DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_movimientos')->insert([
            'id_producto'                => (int) $data['id_producto'],
            'codigo_producto'            => $data['codigo_producto'],
            'tipo_movimiento'            => $data['tipo_movimiento'],
            'id_ubicacion_anterior'      => $data['id_ubicacion_anterior'] ?? null,
            'ubicacion_anterior_texto'   => $data['ubicacion_anterior_texto'] ?? null,
            'id_ubicacion_nueva'         => $data['id_ubicacion_nueva'] ?? null,
            'ubicacion_nueva_texto'      => $data['ubicacion_nueva_texto'] ?? null,
            'id_responsable_anterior'    => $data['id_responsable_anterior'] ?? null,
            'responsable_anterior_texto' => $data['responsable_anterior_texto'] ?? null,
            'id_responsable_nuevo'       => $data['id_responsable_nuevo'] ?? null,
            'responsable_nuevo_texto'    => $data['responsable_nuevo_texto'] ?? null,
            'estatus_anterior'           => $data['estatus_anterior'] ?? null,
            'estatus_nuevo'              => $data['estatus_nuevo'] ?? null,
            'fecha_movimiento'           => $data['fecha_movimiento'] ?? date('Y-m-d H:i:s'),
            'motivo'                     => $data['motivo'],
            'observaciones'              => $data['observaciones'] ?: null,
            'realizado_por'              => (int) $data['realizado_por'],
        ]);

        return (int) $this->db->insertID();
    }
}
