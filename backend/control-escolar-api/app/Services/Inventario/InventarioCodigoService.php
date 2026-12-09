<?php

declare(strict_types=1);

namespace App\Services\Inventario;

use App\Models\InventarioProductoModel;

/**
 * Servicio de generación automática e irrepetible de códigos únicos (ESC-000001).
 */
final class InventarioCodigoService
{
    private InventarioProductoModel $productoModel;

    public function __construct()
    {
        $this->productoModel = new InventarioProductoModel();
    }

    public function generarSiguienteCodigo(): string
    {
        $seq = $this->productoModel->findNextCodigoSequence();
        do {
            $codigo = sprintf('ESC-%06d', $seq);
            $seq++;
        } while ($this->productoModel->existsByCodigo($codigo));

        return $codigo;
    }
}
