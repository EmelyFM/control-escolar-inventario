<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador del catálogo de materias asociadas a grado (RN-05, RN-06).
 */
final class MateriaController extends Controller
{
    private MateriaModel $model;
    private GradoModel $gradoModel;

    public function __construct()
    {
        $this->model = new MateriaModel();
        $this->gradoModel = new GradoModel();
    }

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('materias/index', [
            'pageTitle'   => 'Catálogo de Materias',
            'activeRoute' => 'materias/index',
            'pageScripts' => ['public/js/modules/materias.js'],
        ]);
    }

    public function list(): void
    {
        $this->requireMethod('GET');
        $this->requireRole(['ADMIN', 'DOCENTE']);

        $idGrado = isset($_GET['id_grado']) && Validator::isPositiveInt($_GET['id_grado'])
            ? (int) $_GET['id_grado']
            : null;
        $onlyActive = isset($_GET['activos']) && $_GET['activos'] === '1';

        $items = $this->model->getAll($idGrado, $onlyActive);
        $this->jsonSuccess('Materias obtenidas correctamente.', ['items' => $items]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $clave = strtoupper(Validator::cleanString($payload['clave'] ?? ''));
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        // RN-05: Cada materia debe asociarse a un grado válido
        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            $this->jsonError('Debes asociar la materia a un grado académico válido (RN-05).', 422);
        }

        if (!Validator::isValidClave($clave)) {
            $this->jsonError('La clave debe tener de 3 a 20 caracteres alfanuméricos o guion (ej. ESP-101).', 422);
        }

        if (!Validator::isValidMateriaNombre($nombre)) {
            $this->jsonError('El nombre de la materia debe contener únicamente letras (sin números).', 422);
        }

        if ($this->model->existsClave($clave)) {
            $this->jsonError('Ya existe una materia registrada con esa clave.', 409);
        }

        if ($this->model->existsNombreInGrado($idGrado, $nombre)) {
            $this->jsonError('Ya existe una materia con ese nombre en el grado seleccionado.', 409);
        }

        $id = $this->model->create($idGrado, $clave, $nombre, $activo);
        $this->jsonSuccess('Materia registrada correctamente.', ['id_materia' => $id], 201);
    }

    public function update(): void
    {
        $this->requireMethod(['PUT', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_materia'] ?? 0);
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $clave = strtoupper(Validator::cleanString($payload['clave'] ?? ''));
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('La materia especificada no existe.', 404);
        }

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            $this->jsonError('Debes asociar la materia a un grado académico válido (RN-05).', 422);
        }

        if (!Validator::isValidClave($clave)) {
            $this->jsonError('La clave debe tener de 3 a 20 caracteres alfanuméricos o guion (ej. ESP-101).', 422);
        }

        if (!Validator::isValidMateriaNombre($nombre)) {
            $this->jsonError('El nombre de la materia debe contener únicamente letras (sin números).', 422);
        }

        if ($this->model->existsClave($clave, $id)) {
            $this->jsonError('Otra materia ya utiliza esa clave.', 409);
        }

        if ($this->model->existsNombreInGrado($idGrado, $nombre, $id)) {
            $this->jsonError('Ya existe otra materia con ese nombre en el grado seleccionado.', 409);
        }

        $this->model->update($id, $idGrado, $clave, $nombre, $activo);
        $this->jsonSuccess('Materia actualizada correctamente.');
    }

    public function delete(): void
    {
        $this->requireMethod(['DELETE', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_materia'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('La materia especificada no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            $this->jsonError('No se puede eliminar la materia porque tiene actividades académicas registradas.', 409);
        }

        $this->model->delete($id);
        $this->jsonSuccess('Materia eliminada correctamente.');
    }
}
