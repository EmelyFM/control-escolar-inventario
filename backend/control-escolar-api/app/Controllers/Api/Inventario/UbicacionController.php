<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioUbicacionModel;
use App\Services\Inventario\InventarioAuditoriaService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CRUD de ubicaciones físicas del plantel (exclusivo ADMIN).
 */
final class UbicacionController extends BaseApiController
{
    private InventarioUbicacionModel $model;
    private InventarioAuditoriaService $auditoria;

    public function __construct()
    {
        $this->model = new InventarioUbicacionModel();
        $this->auditoria = new InventarioAuditoriaService();
    }

    public function index(): ResponseInterface
    {
        $onlyActive = (string) ($this->request->getGet('activos') ?? '') === '1';
        $items = $this->model->getAll($onlyActive);
        return $this->jsonSuccess('Ubicaciones obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $data = $this->sanitizePayload($payload);
        if (isset($data['error'])) {
            return $this->jsonError($data['error'], 422);
        }

        $id = $this->model->create($data);
        $this->auditoria->log(
            'inventario_ubicaciones',
            $id,
            'CREATE',
            "Ubicación creada: {$data['edificio']} - {$data['area']}",
            (int) $this->currentIdUsuario(),
            null,
            $data,
            $this->request->getIPAddress()
        );

        return $this->jsonCreated('Ubicación registrada correctamente.', ['id_ubicacion' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La ubicación no existe.', 404);
        }

        $payload = $this->getPayload();
        $data = $this->sanitizePayload($payload);
        if (isset($data['error'])) {
            return $this->jsonError($data['error'], 422);
        }

        $this->model->update($id, $data);
        $this->auditoria->log(
            'inventario_ubicaciones',
            $id,
            'UPDATE',
            "Ubicación actualizada: {$data['edificio']} - {$data['area']}",
            (int) $this->currentIdUsuario(),
            $actual,
            $data,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Ubicación actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La ubicación no existe.', 404);
        }

        if ($this->model->countProductos($id) > 0) {
            return $this->jsonError('No se puede eliminar la ubicación porque tiene artículos asignados.', 409);
        }

        $this->model->delete($id);
        $this->auditoria->log(
            'inventario_ubicaciones',
            $id,
            'DELETE',
            "Ubicación eliminada: {$actual['edificio']} - {$actual['area']}",
            (int) $this->currentIdUsuario(),
            $actual,
            null,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Ubicación eliminada correctamente.');
    }

    private function sanitizePayload(array $payload): array
    {
        $edificio = SchoolValidator::cleanString($payload['edificio'] ?? '');
        $piso = SchoolValidator::cleanString($payload['piso'] ?? '');
        $area = SchoolValidator::cleanString($payload['area'] ?? '');

        if ($edificio === '' || $piso === '' || $area === '') {
            return ['error' => 'Edificio, piso y área son campos obligatorios.'];
        }

        return [
            'edificio'    => $edificio,
            'piso'        => $piso,
            'area'        => $area,
            'numero_aula' => SchoolValidator::cleanString($payload['numero_aula'] ?? ''),
            'laboratorio' => SchoolValidator::cleanString($payload['laboratorio'] ?? ''),
            'oficina'     => SchoolValidator::cleanString($payload['oficina'] ?? ''),
            'almacen'     => SchoolValidator::cleanString($payload['almacen'] ?? ''),
            'descripcion' => SchoolValidator::cleanString($payload['descripcion'] ?? ''),
            'activo'      => isset($payload['activo']) ? (int) ((bool) $payload['activo']) : 1,
        ];
    }
}
