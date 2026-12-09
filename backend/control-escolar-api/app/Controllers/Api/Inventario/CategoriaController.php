<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioCategoriaModel;
use App\Services\Inventario\InventarioAuditoriaService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CRUD de categorías de inventario escolar (exclusivo ADMIN).
 */
final class CategoriaController extends BaseApiController
{
    private InventarioCategoriaModel $model;
    private InventarioAuditoriaService $auditoria;

    public function __construct()
    {
        $this->model = new InventarioCategoriaModel();
        $this->auditoria = new InventarioAuditoriaService();
    }

    public function index(): ResponseInterface
    {
        $onlyActive = (string) ($this->request->getGet('activos') ?? '') === '1';
        $items = $this->model->getAll($onlyActive);
        return $this->jsonSuccess('Categorías obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $descripcion = SchoolValidator::cleanString($payload['descripcion'] ?? '');
        $activo = isset($payload['activo']) ? (int) ((bool) $payload['activo']) : 1;

        if ($nombre === '') {
            return $this->jsonError('El nombre de la categoría es obligatorio.', 422);
        }
        if ($this->model->existsByNombre($nombre)) {
            return $this->jsonError('Ya existe una categoría con ese nombre.', 409);
        }

        $id = $this->model->create([
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
            'activo'      => $activo,
        ]);

        $this->auditoria->log(
            'inventario_categorias',
            $id,
            'CREATE',
            "Categoría creada: {$nombre}",
            (int) $this->currentIdUsuario(),
            null,
            ['nombre' => $nombre, 'activo' => $activo],
            $this->request->getIPAddress()
        );

        return $this->jsonCreated('Categoría registrada correctamente.', ['id_categoria' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La categoría no existe.', 404);
        }

        $payload = $this->getPayload();
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $descripcion = SchoolValidator::cleanString($payload['descripcion'] ?? '');
        $activo = isset($payload['activo']) ? (int) ((bool) $payload['activo']) : (int) $actual['activo'];

        if ($nombre === '') {
            return $this->jsonError('El nombre de la categoría es obligatorio.', 422);
        }
        if ($this->model->existsByNombre($nombre, $id)) {
            return $this->jsonError('Ya existe otra categoría con ese nombre.', 409);
        }

        $this->model->update($id, [
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
            'activo'      => $activo,
        ]);

        $this->auditoria->log(
            'inventario_categorias',
            $id,
            'UPDATE',
            "Categoría actualizada: {$nombre}",
            (int) $this->currentIdUsuario(),
            $actual,
            ['nombre' => $nombre, 'activo' => $activo],
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Categoría actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La categoría no existe.', 404);
        }

        if ($this->model->countProductos($id) > 0) {
            return $this->jsonError('No se puede eliminar la categoría porque tiene productos relacionados. Puedes desactivarla.', 409);
        }

        $this->model->delete($id);
        $this->auditoria->log(
            'inventario_categorias',
            $id,
            'DELETE',
            "Categoría eliminada: {$actual['nombre']}",
            (int) $this->currentIdUsuario(),
            $actual,
            null,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Categoría eliminada correctamente.');
    }
}
