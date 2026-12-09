<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de categorías de inventario escolar.
 */
final class InventarioCategoriaModel extends BaseSchoolModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*,
                (SELECT COUNT(*) FROM inventario_productos p WHERE p.id_categoria = c.id_categoria) AS total_productos
                FROM inventario_categorias c';
        if ($onlyActive) {
            $sql .= ' WHERE c.activo = 1';
        }
        $sql .= ' ORDER BY c.nombre ASC';

        return $this->db->query($sql)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('inventario_categorias')
            ->where('id_categoria', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function existsByNombre(string $nombre, ?int $excludeId = null): bool
    {
        $builder = $this->db->table('inventario_categorias')->where('nombre', $nombre);
        if ($excludeId !== null) {
            $builder->where('id_categoria !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    public function countProductos(int $id): int
    {
        return (int) $this->db->table('inventario_productos')
            ->where('id_categoria', $id)
            ->countAllResults();
    }

    public function create(array $data): int
    {
        $this->db->table('inventario_categorias')->insert([
            'nombre'      => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'activo'      => (int) ($data['activo'] ?? 1),
        ]);

        return (int) $this->db->insertID();
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->table('inventario_categorias')
            ->where('id_categoria', $id)
            ->update([
                'nombre'      => $data['nombre'],
                'descripcion' => $data['descripcion'] ?? null,
                'activo'      => (int) ($data['activo'] ?? 1),
            ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->table('inventario_categorias')
            ->where('id_categoria', $id)
            ->delete();
    }
}
