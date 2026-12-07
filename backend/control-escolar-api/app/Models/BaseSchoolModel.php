<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Clase base para los modelos de acceso a datos con conexión lazy.
 */
abstract class BaseSchoolModel
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }
}
