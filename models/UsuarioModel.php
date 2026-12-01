<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para usuarios, perfiles docentes y ciclo escolar activo.
 */
final class UsuarioModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Busca un usuario por nombre de usuario incluyendo su perfil docente y asignación activa.
     */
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
                WHERE u.username = :username
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch();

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

    /**
     * Obtiene un usuario por su identificador sin exponer password_hash.
     */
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
                WHERE u.id_usuario = :id_usuario
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_usuario' => $idUsuario]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Devuelve el ciclo escolar marcado como activo en el sistema.
     */
    public function getCicloActivo(): ?array
    {
        $sql = "SELECT id_ciclo, nombre, fecha_inicio, fecha_fin, activo
                FROM ciclos_escolares
                WHERE activo = 1
                LIMIT 1";

        $stmt = $this->db->query($sql);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Devuelve el período de evaluación vigente dentro del ciclo activo.
     */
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
                WHERE id_ciclo = :id_ciclo
                  AND activo = 1
                  AND CURDATE() BETWEEN fecha_inicio AND fecha_fin
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_ciclo' => $idCiclo]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Lista todos los usuarios registrados sin incluir hashes de contraseña.
     */
    public function getAll(): array
    {
        $sql = "SELECT id_usuario, username, rol, nombre_completo, activo, created_at
                FROM usuarios
                ORDER BY rol ASC, nombre_completo ASC";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Crea un nuevo usuario con contraseña cifrada mediante bcrypt.
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO usuarios (username, password_hash, rol, nombre_completo, activo)
                VALUES (:username, :password_hash, :rol, :nombre_completo, :activo)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':username'        => $data['username'],
            ':password_hash'   => password_hash($data['password'], PASSWORD_BCRYPT),
            ':rol'             => $data['rol'],
            ':nombre_completo' => $data['nombre_completo'],
            ':activo'          => (int) ($data['activo'] ?? 1),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza la contraseña de un usuario aplicando password_hash().
     */
    public function updatePassword(int $idUsuario, string $plainPassword): bool
    {
        $sql = "UPDATE usuarios
                SET password_hash = :password_hash
                WHERE id_usuario = :id_usuario";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':password_hash' => password_hash($plainPassword, PASSWORD_BCRYPT),
            ':id_usuario'    => $idUsuario,
        ]);
    }

    /**
     * Activa o desactiva una cuenta de usuario.
     */
    public function setActivo(int $idUsuario, int $activo): bool
    {
        $sql = "UPDATE usuarios
                SET activo = :activo
                WHERE id_usuario = :id_usuario";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':activo'     => $activo ? 1 : 0,
            ':id_usuario' => $idUsuario,
        ]);
    }
}
