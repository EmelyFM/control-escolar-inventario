<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador del catálogo de grupos escolares (RN-06).
 */
final class GrupoController extends Controller
{
    private GrupoModel $model;
    private GradoModel $gradoModel;

    public function __construct()
    {
        $this->model = new GrupoModel();
        $this->gradoModel = new GradoModel();
    }

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('grupos/index', [
            'pageTitle'   => 'Catálogo de Grupos',
            'activeRoute' => 'grupos/index',
            'pageScripts' => ['public/js/modules/grupos.js'],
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
        $this->jsonSuccess('Grupos obtenidos correctamente.', ['items' => $items]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $nombre = strtoupper(Validator::cleanString($payload['nombre'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            $this->jsonError('Selecciona un grado académico válido.', 422);
        }

        if (!Validator::isOnlyLettersNoSpace($nombre, 1, 10)) {
            $this->jsonError('El grupo debe contener únicamente letras (ej. A, B, C), máximo 10 caracteres.', 422);
        }

        if ($this->model->existsInGrado($idGrado, $nombre)) {
            $this->jsonError('Ya existe ese grupo dentro del grado seleccionado.', 409);
        }

        $id = $this->model->create($idGrado, $nombre, $activo);
        $this->jsonSuccess('Grupo registrado correctamente.', ['id_grupo' => $id], 201);
    }

    public function update(): void
    {
        $this->requireMethod(['PUT', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_grupo'] ?? 0);
        $idGrado = (int) ($payload['id_grado'] ?? 0);
        $nombre = strtoupper(Validator::cleanString($payload['nombre'] ?? ''));
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El grupo especificado no existe.', 404);
        }

        if ($idGrado <= 0 || !$this->gradoModel->findById($idGrado)) {
            $this->jsonError('Selecciona un grado académico válido.', 422);
        }

        if (!Validator::isOnlyLettersNoSpace($nombre, 1, 10)) {
            $this->jsonError('El grupo debe contener únicamente letras (ej. A, B, C), máximo 10 caracteres.', 422);
        }

        if ($this->model->existsInGrado($idGrado, $nombre, $id)) {
            $this->jsonError('Ya existe otro grupo con ese nombre en el grado seleccionado.', 409);
        }

        $this->model->update($id, $idGrado, $nombre, $activo);
        $this->jsonSuccess('Grupo actualizado correctamente.');
    }

    public function delete(): void
    {
        $this->requireMethod(['DELETE', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_grupo'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El grupo especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            $this->jsonError('No se puede eliminar el grupo porque tiene alumnos inscritos o docentes asignados.', 409);
        }

        $this->model->delete($id);
        $this->jsonSuccess('Grupo eliminado correctamente.');
    }
}
