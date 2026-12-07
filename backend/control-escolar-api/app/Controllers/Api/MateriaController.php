<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\GradoModel;
use App\Models\MateriaModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST del catálogo de materias asociadas a grado (RN-05, RN-06).
 */
final class MateriaController extends BaseApiController
{
    private MateriaModel $model;
    private GradoModel $gradoModel;

    public function __construct()
    {
        $this->model = new MateriaModel();
        $this->gradoModel = new GradoModel();
    }

    public function index(): ResponseInterface
    {
        $idGradoRaw = $this->request->getGet('id_grado');
        $idGrado = SchoolValidator::isPositiveInt($idGradoRaw) ? (int) $idGradoRaw : null;
        $onlyActive = $this->request->getGet('activos') === '1';

        $items = $this->model->getAll($idGrado, $onlyActive);
        return $this->jsonSuccess('Materias obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $clave = strtoupper(SchoolValidator::cleanString($payload['clave'] ?? ''));
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            return $this->jsonError('Debes asociar la materia a un grado académico válido (RN-05).', 422);
        }

        if (!SchoolValidator::isValidClave($clave)) {
            return $this->jsonError('La clave debe tener de 3 a 20 caracteres alfanuméricos o guion (ej. ESP-101).', 422);
        }

        if (!SchoolValidator::isValidMateriaNombre($nombre)) {
            return $this->jsonError('El nombre de la materia debe contener únicamente letras (sin números).', 422);
        }

        if ($this->model->existsClave($clave)) {
            return $this->jsonError('Ya existe una materia registrada con esa clave.', 409);
        }

        if ($this->model->existsNombreInGrado($idGrado, $nombre)) {
            return $this->jsonError('Ya existe una materia con ese nombre en el grado seleccionado.', 409);
        }

        $id = $this->model->create($idGrado, $clave, $nombre, $activo);
        return $this->jsonCreated('Materia registrada correctamente.', ['id_materia' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_materia'] ?? 0);
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $clave = strtoupper(SchoolValidator::cleanString($payload['clave'] ?? ''));
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('La materia especificada no existe.', 404);
        }

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            return $this->jsonError('Debes asociar la materia a un grado académico válido (RN-05).', 422);
        }

        if (!SchoolValidator::isValidClave($clave)) {
            return $this->jsonError('La clave debe tener de 3 a 20 caracteres alfanuméricos o guion (ej. ESP-101).', 422);
        }

        if (!SchoolValidator::isValidMateriaNombre($nombre)) {
            return $this->jsonError('El nombre de la materia debe contener únicamente letras (sin números).', 422);
        }

        if ($this->model->existsClave($clave, $id)) {
            return $this->jsonError('Otra materia ya utiliza esa clave.', 409);
        }

        if ($this->model->existsNombreInGrado($idGrado, $nombre, $id)) {
            return $this->jsonError('Ya existe otra materia con ese nombre en el grado seleccionado.', 409);
        }

        $this->model->update($id, $idGrado, $clave, $nombre, $activo);
        return $this->jsonSuccess('Materia actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_materia'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('La materia especificada no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar la materia porque tiene actividades académicas registradas.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Materia eliminada correctamente.');
    }
}
