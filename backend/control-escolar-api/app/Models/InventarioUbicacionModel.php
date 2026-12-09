<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de ubicaciones físicas del plantel escolar.
 */
final class InventarioUbicacionModel extends BaseSchoolModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT u.*,
                CONCAT_WS(" → ",
                    u.edificio,
                    u.piso,
                    u.area,
                    NULLIF(CONCAT("Aula ", u.numero_aula), "Aula "),
                    NULLIF(u.laboratorio, ""),
                    NULLIF(u.oficina, ""),
                    NULLIF(u.almacen, "")
                ) AS etiqueta_completa,
                (SELECT COUNT(*) FROM inventario_productos p WHERE p.id_ubicacion = u.id_ubicacion) AS total_productos
                FROM inventario_ubicaciones u';
        if ($onlyActive) {
            $sql .= ' WHERE u.activo = 1';
        }
        $sql .= ' ORDER BY u.edificio ASC, u.piso ASC, u.area ASC';

        return $this->db->query($sql)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.*,
                CONCAT_WS(" → ",
                    u.edificio,
                    u.piso,
                    u.area,
                    NULLIF(CONCAT("Aula ", u.numero_aula), "Aula "),
                    NULLIF(u.laboratorio, ""),
                    NULLIF(u.oficina, ""),
                    NULLIF(u.almacen, "")
                ) AS etiqueta_completa
                FROM inventario_ubicaciones u
                WHERE u.id_ubicacion = ?';
        $row = $this->db->query($sql, [$id])->getRowArray();

        return $row ?: null;
    }

    public function countProductos(int $id): int
    {
        return (int) $this->db->table('inventario_productos')
            ->where('id_ubicacion', $id)
            ->countAllResults();
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_ubicaciones')->insert([
            'edificio'    => $data['edificio'],
            'piso'        => $data['piso'],
            'area'        => $data['area'],
            'numero_aula' => $data['numero_aula'] ?: null,
            'laboratorio' => $data['laboratorio'] ?: null,
            'oficina'     => $data['oficina'] ?: null,
            'almacen'     => $data['almacen'] ?: null,
            'descripcion' => $data['descripcion'] ?: null,
            'activo'      => (int) ($data['activo'] ?? 1),
        ]);

        return (int) $this->db->insertID();
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->table('inventario_ubicaciones')
            ->where('id_ubicacion', $id)
            ->update([
                'edificio'    => $data['edificio'],
                'piso'        => $data['piso'],
                'area'        => $data['area'],
                'numero_aula' => $data['numero_aula'] ?: null,
                'laboratorio' => $data['laboratorio'] ?: null,
                'oficina'     => $data['oficina'] ?: null,
                'almacen'     => $data['almacen'] ?: null,
                'descripcion' => $data['descripcion'] ?: null,
                'activo'      => (int) ($data['activo'] ?? 1),
            ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->table('inventario_ubicaciones')
            ->where('id_ubicacion', $id)
            ->delete();
    }
}
