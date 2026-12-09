<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de auditoría del módulo de inventario escolar.
 */
final class InventarioAuditoriaModel extends BaseSchoolModel
{
    public function registrar(
        string $tabla,
        ?int $idRegistro,
        string $accion,
        string $descripcion,
        int $idUsuario,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?string $ip = null
    ): int {
        $this->db->table('inventario_auditoria')->insert([
            'tabla_afectada'   => $tabla,
            'id_registro'      => $idRegistro,
            'accion'           => $accion,
            'descripcion'      => mb_substr($descripcion, 0, 255),
            'datos_anteriores' => $datosAnteriores !== null ? json_encode($datosAnteriores, JSON_UNESCAPED_UNICODE) : null,
            'datos_nuevos'     => $datosNuevos !== null ? json_encode($datosNuevos, JSON_UNESCAPED_UNICODE) : null,
            'id_usuario'       => $idUsuario,
            'ip_address'       => $ip,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT a.*, u.username, u.nombre_completo AS usuario_nombre
                FROM inventario_auditoria a
                INNER JOIN usuarios u ON u.id_usuario = a.id_usuario
                WHERE 1=1';
        $params = [];

        if (!empty($filters['tabla_afectada'])) {
            $sql .= ' AND a.tabla_afectada = ?';
            $params[] = $filters['tabla_afectada'];
        }
        if (!empty($filters['accion'])) {
            $sql .= ' AND a.accion = ?';
            $params[] = $filters['accion'];
        }

        $sql .= ' ORDER BY a.id_auditoria DESC LIMIT 300';

        return $this->db->query($sql, $params)->getResultArray();
    }
}
