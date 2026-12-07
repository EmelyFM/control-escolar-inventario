<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\GradoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST del catálogo de grados académicos (RN-06).
 */
final class GradoController extends BaseApiController
{
    private GradoModel $model;

    public function __construct()
    {
        $this->model = new GradoModel();
    }

    public function index(): ResponseInterface
    {
        $onlyActive = $this->request->getGet('activos') === '1';
        $items = $this->model->getAll($onlyActive);

        return $this->jsonSuccess('Grados obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $numeroRaw = $payload['numero_grado'] ?? '';
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if (!SchoolValidator::isOnlyDigitsInRange($numeroRaw, 1, 12)) {
            return $this->jsonError('El número de grado debe ser un número entero entre 1 y 12.', 422);
        }
        $numero = (int) $numeroRaw;

        if (!SchoolValidator::isValidDescriptiveText($nombre, 2, 50)) {
            return $this->jsonError('El nombre del grado debe incluir letras (ej. 1° Grado) y tener máximo 50 caracteres.', 422);
        }

        if ($this->model->existsByNumeroOrNombre($numero, $nombre)) {
            return $this->jsonError('Ya existe un grado con ese número o nombre.', 409);
        }

        $id = $this->model->create($numero, $nombre, $activo);
        return $this->jsonCreated('Grado registrado correctamente.', ['id_grado' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_grado'] ?? 0);
        $numeroRaw = $payload['numero_grado'] ?? '';
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El grado especificado no existe.', 404);
        }

        if (!SchoolValidator::isOnlyDigitsInRange($numeroRaw, 1, 12)) {
            return $this->jsonError('El número de grado debe ser un número entero entre 1 y 12.', 422);
        }
        $numero = (int) $numeroRaw;

        if (!SchoolValidator::isValidDescriptiveText($nombre, 2, 50)) {
            return $this->jsonError('El nombre del grado debe incluir letras (ej. 1° Grado) y tener máximo 50 caracteres.', 422);
        }

        if ($this->model->existsByNumeroOrNombre($numero, $nombre, $id)) {
            return $this->jsonError('Otro grado ya utiliza ese número o nombre.', 409);
        }

        $this->model->update($id, $numero, $nombre, $activo);
        return $this->jsonSuccess('Grado actualizado correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_grado'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El grado especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar el grado porque tiene grupos o materias asociadas.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Grado eliminado correctamente.');
    }
}
