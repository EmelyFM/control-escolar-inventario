<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Importa el esquema y datos semilla si la base de datos aún no tiene registros en usuarios.
 */
class BootstrapSchema extends BaseCommand
{
    protected $group       = 'App';
    protected $name        = 'app:bootstrap-schema';
    protected $description = 'Inicializa tablas y datos semilla si la base de datos está vacía.';

    public function run(array $params): void
    {
        $db = Database::connect();
        $exists = $db->query("SHOW TABLES LIKE 'usuarios'")->getRowArray();
        if ($exists) {
            $countRow = $db->query('SELECT COUNT(*) AS total FROM usuarios')->getRowArray();
            if ((int) ($countRow['total'] ?? 0) > 0) {
                $db->query(
                    "UPDATE usuarios SET password_hash = ? WHERE username IN ('director', 'docente1', 'docente2', 'docente3')",
                    ['$2y$12$MJMmdm5WTZ7IW3xd1KXYbOJCeMhTYxdVzDAEyq6IgWfyS/czTfq3C']
                );
                CLI::write('Base de datos ya inicializada.', 'green');
                return;
            }
        }

        $sqlFile = APPPATH . 'Database/control_escolar.sql';
        if (!is_file($sqlFile)) {
            CLI::error('No se encontró app/Database/control_escolar.sql');
            return;
        }

        $mysqli = $db->connID;
        if (!$mysqli instanceof \mysqli) {
            CLI::error('Se requiere conexión MySQLi.');
            return;
        }

        $raw = (string) file_get_contents($sqlFile);
        $raw = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*$/im', '', $raw);
        $raw = preg_replace('/^\s*USE\s+`?sistema_esc`?\s*;\s*$/im', '', (string) $raw);

        // Ejecutar sentencia por sentencia soportando bloques DELIMITER $$ ... DELIMITER ;
        $lines = preg_split('/\R/', (string) $raw) ?: [];
        $delimiter = ';';
        $buffer = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
                $delimiter = $m[1];
                continue;
            }

            $buffer .= $line . "\n";
            $rtrimmed = rtrim($buffer);
            if (str_ends_with($rtrimmed, $delimiter)) {
                $stmt = substr($rtrimmed, 0, -strlen($delimiter));
                $buffer = '';
                if (trim($stmt) !== '' && !$mysqli->query($stmt)) {
                    CLI::error('Error SQL: ' . $mysqli->error);
                    return;
                }
            }
        }

        if (trim($buffer) !== '' && !$mysqli->query($buffer)) {
            CLI::error('Error SQL final: ' . $mysqli->error);
            return;
        }

        CLI::write('Esquema y datos semilla importados correctamente.', 'green');
    }
}
