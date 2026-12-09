<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Importa el esquema y datos semilla si la base de datos aún no tiene la tabla usuarios.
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

        $sql = file_get_contents($sqlFile);
        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*$/im', '', (string) $sql);
        $sql = preg_replace('/^\s*USE\s+`?sistema_esc`?\s*;\s*$/im', '', (string) $sql);

        $mysqli = $db->connID;
        if (!$mysqli instanceof \mysqli) {
            CLI::error('Se requiere conexión MySQLi.');
            return;
        }

        if (!$mysqli->multi_query($sql)) {
            CLI::error('Error importando SQL: ' . $mysqli->error);
            return;
        }

        do {
            if ($result = $mysqli->store_result()) {
                $result->free();
            }
        } while ($mysqli->more_results() && $mysqli->next_result());

        if ($mysqli->errno) {
            CLI::error('Error ejecutando sentencias SQL: ' . $mysqli->error);
            return;
        }

        CLI::write('Esquema y datos semilla importados correctamente.', 'green');
    }
}
