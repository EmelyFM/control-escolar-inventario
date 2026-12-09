<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de productos / activos físicos del inventario escolar.
 */
final class InventarioProductoModel extends BaseSchoolModel
{
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT p.*,
                       c.nombre AS categoria_nombre,
                       u.edificio, u.piso, u.area, u.numero_aula, u.laboratorio, u.oficina, u.almacen,
                       CONCAT_WS(" → ", u.edificio, u.piso, u.area) AS ubicacion_nombre,
                       r.nombre_completo AS responsable_nombre,
                       r.cargo AS responsable_cargo,
                       us.nombre_completo AS registrado_por_nombre
                FROM inventario_productos p
                INNER JOIN inventario_categorias c ON c.id_categoria = p.id_categoria
                INNER JOIN inventario_ubicaciones u ON u.id_ubicacion = p.id_ubicacion
                LEFT JOIN inventario_responsables r ON r.id_responsable = p.id_responsable
                INNER JOIN usuarios us ON us.id_usuario = p.registrado_por
                WHERE 1=1';
        $params = [];

        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $sql .= ' AND (p.codigo LIKE ? OR p.nombre LIKE ? OR p.marca LIKE ? OR p.modelo LIKE ? OR p.numero_serie LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($filters['id_categoria'])) {
            $sql .= ' AND p.id_categoria = ?';
            $params[] = (int) $filters['id_categoria'];
        }
        if (!empty($filters['id_ubicacion'])) {
            $sql .= ' AND p.id_ubicacion = ?';
            $params[] = (int) $filters['id_ubicacion'];
        }
        if (!empty($filters['id_responsable'])) {
            $sql .= ' AND p.id_responsable = ?';
            $params[] = (int) $filters['id_responsable'];
        }
        if (!empty($filters['estado_fisico'])) {
            $sql .= ' AND p.estado_fisico = ?';
            $params[] = $filters['estado_fisico'];
        }
        if (!empty($filters['estatus_administrativo'])) {
            $sql .= ' AND p.estatus_administrativo = ?';
            $params[] = $filters['estatus_administrativo'];
        }

        $sql .= ' ORDER BY p.id_producto DESC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT p.*,
                       c.nombre AS categoria_nombre,
                       u.edificio, u.piso, u.area, u.numero_aula, u.laboratorio, u.oficina, u.almacen,
                       CONCAT_WS(" → ", u.edificio, u.piso, u.area) AS ubicacion_nombre,
                       r.nombre_completo AS responsable_nombre,
                       r.departamento AS responsable_departamento,
                       r.cargo AS responsable_cargo,
                       us.nombre_completo AS registrado_por_nombre
                FROM inventario_productos p
                INNER JOIN inventario_categorias c ON c.id_categoria = p.id_categoria
                INNER JOIN inventario_ubicaciones u ON u.id_ubicacion = p.id_ubicacion
                LEFT JOIN inventario_responsables r ON r.id_responsable = p.id_responsable
                INNER JOIN usuarios us ON us.id_usuario = p.registrado_por
                WHERE p.id_producto = ?';
        $row = $this->db->query($sql, [$id])->getRowArray();

        return $row ?: null;
    }

    public function findNextCodigoSequence(): int
    {
        $row = $this->db->query(
            'SELECT MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)) AS max_seq
             FROM inventario_productos
             WHERE codigo REGEXP "^ESC-[0-9]+$"'
        )->getRowArray();

        return ((int) ($row['max_seq'] ?? 0)) + 1;
    }

    public function existsByCodigo(string $codigo): bool
    {
        return $this->db->table('inventario_productos')->where('codigo', $codigo)->countAllResults() > 0;
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_productos')->insert([
            'codigo'                 => $data['codigo'],
            'nombre'                 => $data['nombre'],
            'id_categoria'           => (int) $data['id_categoria'],
            'descripcion'            => $data['descripcion'] ?: null,
            'marca'                  => $data['marca'] ?: null,
            'modelo'                 => $data['modelo'] ?: null,
            'numero_serie'           => $data['numero_serie'] ?: null,
            'fecha_adquisicion'      => $data['fecha_adquisicion'] ?: null,
            'costo_adquisicion'      => number_format((float) ($data['costo_adquisicion'] ?? 0), 2, '.', ''),
            'estado_fisico'          => $data['estado_fisico'],
            'estatus_administrativo' => $data['estatus_administrativo'],
            'id_ubicacion'           => (int) $data['id_ubicacion'],
            'id_responsable'         => !empty($data['id_responsable']) ? (int) $data['id_responsable'] : null,
            'fotografia'             => $data['fotografia'] ?: null,
            'observaciones'          => $data['observaciones'] ?: null,
            'fecha_registro'         => $data['fecha_registro'] ?? date('Y-m-d H:i:s'),
            'registrado_por'         => (int) $data['registrado_por'],
        ]);

        return (int) $this->db->insertID();
    }

    public function update(int $id, array $data): bool
    {
        $update = [
            'nombre'            => $data['nombre'],
            'id_categoria'      => (int) $data['id_categoria'],
            'descripcion'       => $data['descripcion'] ?: null,
            'marca'             => $data['marca'] ?: null,
            'modelo'            => $data['modelo'] ?: null,
            'numero_serie'      => $data['numero_serie'] ?: null,
            'fecha_adquisicion' => $data['fecha_adquisicion'] ?: null,
            'costo_adquisicion' => number_format((float) ($data['costo_adquisicion'] ?? 0), 2, '.', ''),
            'estado_fisico'     => $data['estado_fisico'],
            'observaciones'     => $data['observaciones'] ?: null,
        ];

        if (array_key_exists('fotografia', $data)) {
            $update['fotografia'] = $data['fotografia'] ?: null;
        }
        if (array_key_exists('estatus_administrativo', $data)) {
            $update['estatus_administrativo'] = $data['estatus_administrativo'];
        }
        if (array_key_exists('id_ubicacion', $data)) {
            $update['id_ubicacion'] = (int) $data['id_ubicacion'];
        }
        if (array_key_exists('id_responsable', $data)) {
            $update['id_responsable'] = $data['id_responsable'] !== null ? (int) $data['id_responsable'] : null;
        }

        return $this->db->table('inventario_productos')
            ->where('id_producto', $id)
            ->update($update);
    }

    public function getDashboardResumen(): array
    {
        $totales = $this->db->query(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estatus_administrativo = "ACTIVO" THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN estatus_administrativo = "INACTIVO" THEN 1 ELSE 0 END) AS inactivos,
                SUM(CASE WHEN estatus_administrativo = "EN_REPARACION" THEN 1 ELSE 0 END) AS en_reparacion,
                SUM(CASE WHEN estatus_administrativo = "DADO_DE_BAJA" THEN 1 ELSE 0 END) AS dados_de_baja,
                SUM(CASE WHEN estatus_administrativo = "EXTRAVIADO" THEN 1 ELSE 0 END) AS extraviados,
                COALESCE(SUM(CASE WHEN estatus_administrativo != "DADO_DE_BAJA" THEN costo_adquisicion ELSE 0 END), 0) AS valor_activo
             FROM inventario_productos'
        )->getRowArray();

        $porCategoria = $this->db->query(
            'SELECT c.nombre AS categoria, COUNT(p.id_producto) AS total
             FROM inventario_categorias c
             LEFT JOIN inventario_productos p ON p.id_categoria = c.id_categoria
             GROUP BY c.id_categoria, c.nombre
             ORDER BY total DESC, c.nombre ASC'
        )->getResultArray();

        $porUbicacion = $this->db->query(
            'SELECT u.edificio, COUNT(p.id_producto) AS total
             FROM inventario_ubicaciones u
             LEFT JOIN inventario_productos p ON p.id_ubicacion = u.id_ubicacion
             GROUP BY u.edificio
             ORDER BY total DESC, u.edificio ASC'
        )->getResultArray();

        $ultimosMovimientos = $this->db->query(
            'SELECT m.*, p.nombre AS producto_nombre, us.nombre_completo AS usuario_nombre
             FROM inventario_movimientos m
             INNER JOIN inventario_productos p ON p.id_producto = m.id_producto
             INNER JOIN usuarios us ON us.id_usuario = m.realizado_por
             ORDER BY m.id_movimiento DESC
             LIMIT 10'
        )->getResultArray();

        return [
            'totales'             => $totales,
            'por_categoria'       => $porCategoria,
            'por_ubicacion'       => $porUbicacion,
            'ultimos_movimientos' => $ultimosMovimientos,
        ];
    }
}
