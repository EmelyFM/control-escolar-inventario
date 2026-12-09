<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Models\InventarioMovimientoModel;
use App\Services\Inventario\InventarioMovimientoService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador del historial y registro de movimientos de inventario (exclusivo ADMIN).
 */
final class MovimientoController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $filters = [
            'id_producto'     => $this->request->getGet('id_producto'),
            'tipo_movimiento' => strtoupper(trim((string) ($this->request->getGet('tipo_movimiento') ?? ''))),
            'fecha_inicio'    => trim((string) ($this->request->getGet('fecha_inicio') ?? '')),
            'fecha_fin'       => trim((string) ($this->request->getGet('fecha_fin') ?? '')),
            'q'               => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $items = (new InventarioMovimientoModel())->getAll($filters);
        return $this->jsonSuccess('Movimientos obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $res = (new InventarioMovimientoService())->registrar(
            $this->getPayload(),
            (int) $this->currentIdUsuario(),
            $this->request->getIPAddress()
        );

        if (isset($res['error'])) {
            return $this->jsonError($res['error'], $res['status'] ?? 422);
        }

        return $this->jsonCreated('Movimiento registrado correctamente.', $res);
    }
}
