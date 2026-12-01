<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Conexión Singleton PDO hacia la base de datos control_escolar.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    /**
     * Obtiene la instancia única de PDO configurada con consultas preparadas reales.
     *
     * @throws RuntimeException Si no se logra establecer conexión con MySQL.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET time_zone = '-06:00'");
            self::$instance = $pdo;
            return self::$instance;
        } catch (PDOException $e) {
            error_log('[Database] Error de conexión PDO: ' . $e->getMessage());
            throw new RuntimeException('No se pudo establecer conexión con la base de datos.');
        }
    }
}
