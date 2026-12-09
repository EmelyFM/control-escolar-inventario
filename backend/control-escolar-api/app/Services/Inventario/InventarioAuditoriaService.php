<?php

declare(strict_types=1);

namespace App\Services\Inventario;

use App\Models\InventarioAuditoriaModel;

/**
 * Servicio centralizado de auditoría del módulo de inventario escolar.
 */
final class InventarioAuditoriaService
{
    private InventarioAuditoriaModel $auditoriaModel;

    public function __construct()
    {
        $this->auditoriaModel = new InventarioAuditoriaModel();
    }

    public function log(
        string $tabla,
        ?int $idRegistro,
        string $accion,
        string $descripcion,
        int $idUsuario,
        ?array $antes = null,
        ?array $despues = null,
        ?string $ip = null
    ): void {
        $this->auditoriaModel->registrar($tabla, $idRegistro, $accion, $descripcion, $idUsuario, $antes, $despues, $ip);
    }
}
