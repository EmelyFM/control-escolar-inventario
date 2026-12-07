<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\CicloEscolarModel;
use App\Models\EvaluacionModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST del catálogo de ciclos escolares (RN-06).
 */
final class CicloEscolarController extends BaseApiController
{
    private CicloEscolarModel $model;
    private EvaluacionModel $evaluacionModel;

    public function __construct()
    {
        $this->model = new CicloEscolarModel();
        $this->evaluacionModel = new EvaluacionModel();
    }

    public function index(): ResponseInterface
    {
        $items = $this->model->getAll();
        return $this->jsonSuccess('Ciclos escolares obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $fechaInicio = trim((string) ($payload['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($payload['fecha_fin'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 0;

        if (!SchoolValidator::isValidCicloNombre($nombre)) {
            return $this->jsonError('El nombre del ciclo escolar debe tener formato YYYY-YYYY (ej. 2026-2027) con año final mayor al inicial.', 422);
        }
        if (!SchoolValidator::isValidDate($fechaInicio) || !SchoolValidator::isValidDate($fechaFin)) {
            return $this->jsonError('Fecha de inicio y fecha de fin válidas son obligatorias.', 422);
        }

        if ($fechaFin <= $fechaInicio) {
            return $this->jsonError('La fecha de fin debe ser posterior a la fecha de inicio.', 422);
        }

        if ($this->model->existsNombre($nombre)) {
            return $this->jsonError('Ya existe un ciclo escolar con ese nombre.', 409);
        }

        $id = $this->model->create($nombre, $fechaInicio, $fechaFin, $activo);
        if ($activo === 1) {
            $this->evaluacionModel->ensurePeriodosCiclo($id);
        }
        return $this->jsonCreated('Ciclo escolar registrado correctamente.', ['id_ciclo' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_ciclo'] ?? 0);
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $fechaInicio = trim((string) ($payload['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($payload['fecha_fin'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 0;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El ciclo escolar especificado no existe.', 404);
        }

        if (!SchoolValidator::isValidCicloNombre($nombre)) {
            return $this->jsonError('El nombre del ciclo escolar debe tener formato YYYY-YYYY (ej. 2026-2027) con año final mayor al inicial.', 422);
        }
        if (!SchoolValidator::isValidDate($fechaInicio) || !SchoolValidator::isValidDate($fechaFin)) {
            return $this->jsonError('Fecha de inicio y fecha de fin válidas son obligatorias.', 422);
        }

        if ($fechaFin <= $fechaInicio) {
            return $this->jsonError('La fecha de fin debe ser posterior a la fecha de inicio.', 422);
        }

        if ($this->model->existsNombre($nombre, $id)) {
            return $this->jsonError('Otro ciclo escolar ya utiliza ese nombre.', 409);
        }

        $this->model->update($id, $nombre, $fechaInicio, $fechaFin, $activo);
        if ($activo === 1) {
            $this->evaluacionModel->ensurePeriodosCiclo($id);
        }
        return $this->jsonSuccess('Ciclo escolar actualizado correctamente.');
    }

    public function activar(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_ciclo'] ?? 0);
        $ciclo = $this->model->findById($id);

        if ($id <= 0 || !$ciclo) {
            return $this->jsonError('El ciclo escolar especificado no existe.', 404);
        }

        $this->model->activar($id);
        $this->evaluacionModel->ensurePeriodosCiclo($id);
        return $this->jsonSuccess('Ciclo escolar activado correctamente.', ['ciclo' => $this->model->findById($id)]);
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_ciclo'] ?? 0);
        $ciclo = $this->model->findById($id);

        if ($id <= 0 || !$ciclo) {
            return $this->jsonError('El ciclo escolar especificado no existe.', 404);
        }

        if ((int) $ciclo['activo'] === 1) {
            return $this->jsonError('No puedes eliminar el ciclo escolar actualmente activo.', 409);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar el ciclo porque tiene inscripciones, asignaciones, períodos o incidencias asociadas.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Ciclo escolar eliminado correctamente.');
    }
}
