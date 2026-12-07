<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para usuarios, perfiles docentes y ciclo escolar activo.
 */
final class UsuarioModel extends BaseSchoolModel
{
    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.username,
                    u.password_hash,
                    u.rol,
                    u.nombre_completo,
                    u.activo,
                    d.id_docente,
                    CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre,
                    ad.id_asignacion,
                    ad.id_grupo,
                    ad.id_ciclo,
                    g.nombre AS grupo_nombre,
                    gr.id_grado,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM usuarios u
                LEFT JOIN docentes d
                    ON d.id_usuario = u.id_usuario AND d.activo = 1
                LEFT JOIN ciclos_escolares c
                    ON c.activo = 1
                LEFT JOIN asignaciones_docentes ad
                    ON ad.id_docente = d.id_docente AND ad.id_ciclo = c.id_ciclo AND ad.activo = 1
                LEFT JOIN grupos g
                    ON g.id_grupo = ad.id_grupo
                LEFT JOIN grados gr
                    ON gr.id_grado = g.id_grado
                WHERE u.username = ?
                LIMIT 1";

        $row = $this->db->query($sql, [$username])->getRowArray();
        if (!$row) {
            return null;
        }

        $row['asignacion'] = null;
        if (!empty($row['id_asignacion'])) {
            $row['asignacion'] = [
                'id_asignacion' => (int) $row['id_asignacion'],
                'id_grupo'      => (int) $row['id_grupo'],
                'id_grado'      => (int) $row['id_grado'],
                'numero_grado'  => (int) $row['numero_grado'],
                'grado_nombre'  => (string) $row['grado_nombre'],
                'grupo_nombre'  => (string) $row['grupo_nombre'],
                'id_ciclo'      => (int) $row['id_ciclo'],
                'ciclo_nombre'  => (string) $row['ciclo_nombre'],
            ];
        }

        return $row;
    }

    public function findById(int $idUsuario): ?array
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.username,
                    u.rol,
                    u.nombre_completo,
                    u.activo,
                    u.created_at,
                    d.id_docente
                FROM usuarios u
                LEFT JOIN docentes d ON d.id_usuario = u.id_usuario
                WHERE u.id_usuario = ?
                LIMIT 1";

        return $this->db->query($sql, [$idUsuario])->getRowArray() ?: null;
    }

    public function getCicloActivo(): ?array
    {
        $sql = "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo
                FROM ciclos_escolares
                WHERE activo = 1
                LIMIT 1";

        return $this->db->query($sql)->getRowArray() ?: null;
    }

    public function getPeriodoActivo(?int $idCiclo = null): ?array
    {
        if ($idCiclo === null) {
            $ciclo = $this->getCicloActivo();
            if (!$ciclo) {
                return null;
            }
            $idCiclo = (int) $ciclo['id_ciclo'];
        }

        $sql = "SELECT id_periodo, id_ciclo, numero_periodo, nombre, fecha_inicio, fecha_fin, activo
                FROM periodos_evaluacion
                WHERE id_ciclo = ?
                  AND activo = 1
                  AND CURDATE() BETWEEN fecha_inicio AND fecha_fin
                LIMIT 1";

        return $this->db->query($sql, [$idCiclo])->getRowArray() ?: null;
    }

    public function getAll(): array
    {
        $sql = "SELECT id_usuario, username, rol, nombre_completo, activo, created_at
                FROM usuarios
                ORDER BY rol ASC, nombre_completo ASC";

        return $this->db->query($sql)->getResultArray();
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO usuarios (username, password_hash, rol, nombre_completo, activo)
                VALUES (?, ?, ?, ?, ?)";

        $this->db->query($sql, [
            $data['username'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['rol'],
            $data['nombre_completo'],
            (int) ($data['activo'] ?? 1),
        ]);

        return (int) $this->db->insertID();
    }

    public function updatePassword(int $idUsuario, string $plainPassword): bool
    {
        $sql = "UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?";
        return (bool) $this->db->query($sql, [
            password_hash($plainPassword, PASSWORD_BCRYPT),
            $idUsuario,
        ]);
    }

    public function setActivo(int $idUsuario, int $activo): bool
    {
        $sql = "UPDATE usuarios SET activo = ? WHERE id_usuario = ?";
        return (bool) $this->db->query($sql, [
            $activo ? 1 : 0,
            $idUsuario,
        ]);
    }
}
