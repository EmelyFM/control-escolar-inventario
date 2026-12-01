<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador del catálogo de grados académicos (RN-06).
 */
final class GradoController extends Controller
{
    private GradoModel $model;

    public function __construct()
    {
        $this->model = new GradoModel();
    }

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('grados/index', [
            'pageTitle'   => 'Catálogo de Grados',
            'activeRoute' => 'grados/index',
            'pageScripts' => ['public/js/modules/grados.js'],
        ]);
    }

    public function list(): void
    {
        $this->requireMethod('GET');
        $this->requireRole(['ADMIN', 'DOCENTE']);

        $onlyActive = isset($_GET['activos']) && $_GET['activos'] === '1';
        $items = $this->model->getAll($onlyActive);

        $this->jsonSuccess('Grados obtenidos correctamente.', ['items' => $items]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $numeroRaw = $payload['numero_grado'] ?? '';
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if (!Validator::isOnlyDigitsInRange($numeroRaw, 1, 12)) {
            $this->jsonError('El número de grado debe ser un número entero entre 1 y 12.', 422);
        }
        $numero = (int) $numeroRaw;

        if (!Validator::isValidDescriptiveText($nombre, 2, 50)) {
            $this->jsonError('El nombre del grado debe incluir letras (ej. 1° Grado) y tener máximo 50 caracteres.', 422);
        }

        if ($this->model->existsByNumeroOrNombre($numero, $nombre)) {
            $this->jsonError('Ya existe un grado con ese número o nombre.', 409);
        }

        $id = $this->model->create($numero, $nombre, $activo);
        $this->jsonSuccess('Grado registrado correctamente.', ['id_grado' => $id], 201);
    }

    public function update(): void
    {
        $this->requireMethod(['PUT', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_grado'] ?? 0);
        $numeroRaw = $payload['numero_grado'] ?? '';
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El grado especificado no existe.', 404);
        }

        if (!Validator::isOnlyDigitsInRange($numeroRaw, 1, 12)) {
            $this->jsonError('El número de grado debe ser un número entero entre 1 y 12.', 422);
        }
        $numero = (int) $numeroRaw;

        if (!Validator::isValidDescriptiveText($nombre, 2, 50)) {
            $this->jsonError('El nombre del grado debe incluir letras (ej. 1° Grado) y tener máximo 50 caracteres.', 422);
        }

        if ($this->model->existsByNumeroOrNombre($numero, $nombre, $id)) {
            $this->jsonError('Otro grado ya utiliza ese número o nombre.', 409);
        }

        $this->model->update($id, $numero, $nombre, $activo);
        $this->jsonSuccess('Grado actualizado correctamente.');
    }

    public function delete(): void
    {
        $this->requireMethod(['DELETE', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_grado'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El grado especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            $this->jsonError('No se puede eliminar el grado porque tiene grupos o materias asociadas.', 409);
        }

        $this->model->delete($id);
        $this->jsonSuccess('Grado eliminado correctamente.');
    }
}
