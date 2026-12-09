<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioResponsableModel;
use App\Services\Inventario\InventarioAuditoriaService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CRUD de responsables de resguardo de activos (exclusivo ADMIN).
 */
final class ResponsableController extends BaseApiController
{
    private InventarioResponsableModel $model;
    private InventarioAuditoriaService $auditoria;

    public function __construct()
    {
        $this->model = new InventarioResponsableModel();
        $this->auditoria = new InventarioAuditoriaService();
    }

    public function index(): ResponseInterface
    {
        $estado = strtoupper(trim((string) ($this->request->getGet('estado') ?? '')));
        if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $estado = null;
        }

        $items = $this->model->getAll($estado);
        return $this->jsonSuccess('Responsables obtenidos correctamente.', ['items' => $items]);
    }

    public function show(int $id = 0): ResponseInterface
    {
        $item = $id > 0 ? $this->model->findById($id) : null;
        if (!$item) {
            return $this->jsonError('El responsable no existe.', 404);
        }

        $productos = $this->model->getProductosBajoResguardo($id);
        return $this->jsonSuccess('Detalle del responsable obtenido correctamente.', [
            'item'      => $item,
            'productos' => $productos,
        ]);
    }

    public function create(): ResponseInterface
    {
        $data = $this->validatePayload($this->getPayload());
        if (isset($data['error'])) {
            return $this->jsonError($data['error'], 422);
        }

        if ($data['correo'] !== '' && $this->model->existsByCorreo($data['correo'])) {
            return $this->jsonError('Ya existe un responsable registrado con ese correo electrónico.', 409);
        }

        $id = $this->model->create($data);
        $this->auditoria->log(
            'inventario_responsables',
            $id,
            'CREATE',
            "Responsable creado: {$data['nombre_completo']}",
            (int) $this->currentIdUsuario(),
            null,
            $data,
            $this->request->getIPAddress()
        );

        return $this->jsonCreated('Responsable registrado correctamente.', ['id_responsable' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('El responsable no existe.', 404);
        }

        $data = $this->validatePayload($this->getPayload());
        if (isset($data['error'])) {
            return $this->jsonError($data['error'], 422);
        }

        if ($data['correo'] !== '' && $this->model->existsByCorreo($data['correo'], $id)) {
            return $this->jsonError('Ya existe otro responsable con ese correo electrónico.', 409);
        }

        $this->model->update($id, $data);
        $this->auditoria->log(
            'inventario_responsables',
            $id,
            'UPDATE',
            "Responsable actualizado: {$data['nombre_completo']}",
            (int) $this->currentIdUsuario(),
            $actual,
            $data,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Responsable actualizado correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('El responsable no existe.', 404);
        }

        $productos = $this->model->getProductosBajoResguardo($id);
        if ($productos !== []) {
            return $this->jsonError('No se puede eliminar el responsable porque tiene artículos asignados. Cámbialo a estado INACTIVO.', 409);
        }

        $this->model->delete($id);
        $this->auditoria->log(
            'inventario_responsables',
            $id,
            'DELETE',
            "Responsable eliminado: {$actual['nombre_completo']}",
            (int) $this->currentIdUsuario(),
            $actual,
            null,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Responsable eliminado correctamente.');
    }

    private function validatePayload(array $payload): array
    {
        $nombre = SchoolValidator::cleanString($payload['nombre_completo'] ?? '');
        $departamento = SchoolValidator::cleanString($payload['departamento'] ?? '');
        $cargo = SchoolValidator::cleanString($payload['cargo'] ?? '');
        $correo = trim((string) ($payload['correo'] ?? ''));
        $telefono = SchoolValidator::cleanString($payload['telefono'] ?? '');
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ACTIVO')));

        if ($nombre === '' || $departamento === '' || $cargo === '') {
            return ['error' => 'Nombre completo, departamento y cargo son obligatorios.'];
        }
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'El correo electrónico no tiene un formato válido.'];
        }
        if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $estado = 'ACTIVO';
        }

        return [
            'nombre_completo' => $nombre,
            'departamento'    => $departamento,
            'cargo'           => $cargo,
            'correo'          => $correo,
            'telefono'        => $telefono,
            'estado'          => $estado,
        ];
    }
}
