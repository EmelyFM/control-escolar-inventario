<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de bajas definitivas de activos (sin eliminación física).
 */
final class InventarioBajaModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT b.*,
                       p.nombre AS producto_nombre, p.marca, p.modelo, p.numero_serie,
                       c.nombre AS categoria_nombre,
                       CONCAT_WS(" → ", ub.edificio, ub.piso, ub.area) AS ubicacion_nombre,
                       u.nombre_completo AS autorizado_por_nombre
                FROM inventario_bajas b
                INNER JOIN inventario_productos p ON p.id_producto = b.id_producto
                INNER JOIN inventario_categorias c ON c.id_categoria = p.id_categoria
                INNER JOIN inventario_ubicaciones ub ON ub.id_ubicacion = p.id_ubicacion
                INNER JOIN usuarios u ON u.id_usuario = b.autorizado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['fecha_inicio'])) {
            $sql .= ' AND b.fecha_baja >= ?';
            $params[] = $filters['fecha_inicio'];
        }
        if (!empty($filters['fecha_fin'])) {
            $sql .= ' AND b.fecha_baja <= ?';
            $params[] = $filters['fecha_fin'];
        }

        $sql .= ' ORDER BY b.id_baja DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function existsForProducto(int $idProducto): bool
    {
        return $this->db->table('inventario_bajas')
            ->where('id_producto', $idProducto)
            ->countAllResults() > 0;
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_bajas')->insert([
            'id_producto'     => (int) $data['id_producto'],
            'codigo_producto' => $data['codigo_producto'],
            'motivo_baja'     => $data['motivo_baja'],
            'fecha_baja'      => $data['fecha_baja'],
            'estado_fisico'   => $data['estado_fisico'],
            'observaciones'   => $data['observaciones'] ?: null,
            'autorizado_por'  => (int) $data['autorizado_por'],
        ]);

        return (int) $this->db->insertID();
    }
}
