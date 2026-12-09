<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Models\InventarioAuditoriaModel;
use App\Models\InventarioProductoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dashboard estadístico y bitácora de auditoría de inventario (exclusivo ADMIN).
 */
final class DashboardController extends BaseApiController
{
    public function resumen(): ResponseInterface
    {
        $resumen = (new InventarioProductoModel())->getDashboardResumen();
        return $this->jsonSuccess('Resumen de inventario obtenido correctamente.', $resumen);
    }

    public function auditoria(): ResponseInterface
    {
        $filters = [
            'tabla_afectada' => trim((string) ($this->request->getGet('tabla_afectada') ?? '')),
            'accion'         => trim((string) ($this->request->getGet('accion') ?? '')),
        ];

        $items = (new InventarioAuditoriaModel())->getAll($filters);
        return $this->jsonSuccess('Auditoría de inventario obtenida correctamente.', ['items' => $items]);
    }
}
