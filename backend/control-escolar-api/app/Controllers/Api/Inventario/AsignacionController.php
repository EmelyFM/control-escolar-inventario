<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioAsignacionModel;
use App\Services\Inventario\InventarioAsignacionService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de asignaciones de resguardo (exclusivo ADMIN).
 */
final class AsignacionController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $filters = [
            'id_producto'    => $this->request->getGet('id_producto'),
            'id_responsable' => $this->request->getGet('id_responsable'),
            'activa'         => $this->request->getGet('activa'),
        ];

        $items = (new InventarioAsignacionModel())->getAll($filters);
        return $this->jsonSuccess('Asignaciones obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idProducto = (int) ($payload['id_producto'] ?? 0);
        $idResponsable = (int) ($payload['id_responsable'] ?? 0);
        $motivo = SchoolValidator::cleanString($payload['motivo'] ?? '');
        $observaciones = SchoolValidator::cleanString($payload['observaciones'] ?? '');

        if ($idProducto <= 0 || $idResponsable <= 0) {
            return $this->jsonError('Producto y responsable son obligatorios.', 422);
        }

        $res = (new InventarioAsignacionService())->asignar(
            $idProducto,
            $idResponsable,
            $motivo,
            $observaciones,
            (int) $this->currentIdUsuario(),
            $this->request->getIPAddress()
        );

        if (isset($res['error'])) {
            return $this->jsonError($res['error'], $res['status'] ?? 422);
        }

        return $this->jsonCreated('Artículo asignado correctamente.', $res);
    }
}
