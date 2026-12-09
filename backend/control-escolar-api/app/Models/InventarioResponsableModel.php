<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de responsables de resguardo de activos escolares.
 */
final class InventarioResponsableModel extends BaseSchoolModel
{
    public function getAll(?string $estado = null): array
    {
        $sql = 'SELECT r.*,
                (SELECT COUNT(*) FROM inventario_productos p
                 WHERE p.id_responsable = r.id_responsable
                   AND p.estatus_administrativo != "DADO_DE_BAJA") AS total_productos
                FROM inventario_responsables r';
        $params = [];
        if ($estado !== null && in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $sql .= ' WHERE r.estado = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY r.nombre_completo ASC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('inventario_responsables')
            ->where('id_responsable', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function existsByCorreo(string $correo, ?int $excludeId = null): bool
    {
        if ($correo === '') {
            return false;
        }
        $builder = $this->db->table('inventario_responsables')->where('correo', $correo);
        if ($excludeId !== null) {
            $builder->where('id_responsable !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    public function getProductosBajoResguardo(int $idResponsable): array
    {
        $sql = 'SELECT p.id_producto, p.codigo, p.nombre, p.marca, p.modelo, p.estado_fisico, p.estatus_administrativo,
                       c.nombre AS categoria_nombre,
                       CONCAT_WS(" → ", u.edificio, u.piso, u.area) AS ubicacion_nombre
                FROM inventario_productos p
                INNER JOIN inventario_categorias c ON c.id_categoria = p.id_categoria
                INNER JOIN inventario_ubicaciones u ON u.id_ubicacion = p.id_ubicacion
                WHERE p.id_responsable = ?
                ORDER BY p.codigo ASC';

        return $this->db->query($sql, [$idResponsable])->getResultArray();
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_responsables')->insert([
            'nombre_completo' => $data['nombre_completo'],
            'departamento'    => $data['departamento'],
            'cargo'           => $data['cargo'],
            'correo'          => $data['correo'] ?: null,
            'telefono'        => $data['telefono'] ?: null,
            'estado'          => $data['estado'] ?? 'ACTIVO',
        ]);

        return (int) $this->db->insertID();
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->table('inventario_responsables')
            ->where('id_responsable', $id)
            ->update([
                'nombre_completo' => $data['nombre_completo'],
                'departamento'    => $data['departamento'],
                'cargo'           => $data['cargo'],
                'correo'          => $data['correo'] ?: null,
                'telefono'        => $data['telefono'] ?: null,
                'estado'          => $data['estado'] ?? 'ACTIVO',
            ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->table('inventario_responsables')
            ->where('id_responsable', $id)
            ->delete();
    }
}
