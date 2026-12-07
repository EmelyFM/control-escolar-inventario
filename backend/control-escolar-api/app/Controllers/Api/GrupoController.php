<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\GradoModel;
use App\Models\GrupoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST del catálogo de grupos escolares (RN-06).
 */
final class GrupoController extends BaseApiController
{
    private GrupoModel $model;
    private GradoModel $gradoModel;

    public function __construct()
    {
        $this->model = new GrupoModel();
        $this->gradoModel = new GradoModel();
    }

    public function index(): ResponseInterface
    {
        $idGradoRaw = $this->request->getGet('id_grado');
        $idGrado = SchoolValidator::isPositiveInt($idGradoRaw) ? (int) $idGradoRaw : null;
        $onlyActive = $this->request->getGet('activos') === '1';

        $items = $this->model->getAll($idGrado, $onlyActive);
        return $this->jsonSuccess('Grupos obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $nombre = strtoupper(SchoolValidator::cleanString($payload['nombre'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            return $this->jsonError('Selecciona un grado académico válido.', 422);
        }

        if (!SchoolValidator::isOnlyLettersNoSpace($nombre, 1, 10)) {
            return $this->jsonError('El grupo debe contener únicamente letras (ej. A, B, C), máximo 10 caracteres.', 422);
        }

        if ($this->model->existsInGrado($idGrado, $nombre)) {
            return $this->jsonError('Ya existe ese grupo dentro del grado seleccionado.', 409);
        }

        $id = $this->model->create($idGrado, $nombre, $activo);
        return $this->jsonCreated('Grupo registrado correctamente.', ['id_grupo' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_grupo'] ?? 0);
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $nombre = strtoupper(SchoolValidator::cleanString($payload['nombre'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El grupo especificado no existe.', 404);
        }

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            return $this->jsonError('Selecciona un grado académico válido.', 422);
        }

        if (!SchoolValidator::isOnlyLettersNoSpace($nombre, 1, 10)) {
            return $this->jsonError('El grupo debe contener únicamente letras (ej. A, B, C), máximo 10 caracteres.', 422);
        }

        if ($this->model->existsInGrado($idGrado, $nombre, $id)) {
            return $this->jsonError('Ya existe otro grupo con ese nombre en el grado seleccionado.', 409);
        }

        $this->model->update($id, $idGrado, $nombre, $activo);
        return $this->jsonSuccess('Grupo actualizado correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_grupo'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El grupo especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar el grupo porque tiene alumnos inscritos o docentes asignados.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Grupo eliminado correctamente.');
    }
}
