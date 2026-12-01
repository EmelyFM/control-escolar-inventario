<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador de inscripciones estudiantiles (RN-04, RN-06).
 */
final class InscripcionController extends Controller
{
    private InscripcionModel $model;
    private AlumnoModel $alumnoModel;
    private GrupoModel $grupoModel;
    private CicloEscolarModel $cicloModel;

    public function __construct()
    {
        $this->model = new InscripcionModel();
        $this->alumnoModel = new AlumnoModel();
        $this->grupoModel = new GrupoModel();
        $this->cicloModel = new CicloEscolarModel();
    }

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('inscripciones/index', [
            'pageTitle'   => 'Gestión de Inscripciones',
            'activeRoute' => 'inscripciones/index',
            'pageScripts' => ['public/js/modules/inscripciones.js'],
        ]);
    }

    public function list(): void
    {
        $this->requireMethod('GET');
        $this->requireRole('ADMIN');

        $idCiclo = isset($_GET['id_ciclo']) && Validator::isPositiveInt($_GET['id_ciclo'])
            ? (int) $_GET['id_ciclo']
            : null;
        $idGrado = isset($_GET['id_grado']) && Validator::isPositiveInt($_GET['id_grado'])
            ? (int) $_GET['id_grado']
            : null;
        $idGrupo = isset($_GET['id_grupo']) && Validator::isPositiveInt($_GET['id_grupo'])
            ? (int) $_GET['id_grupo']
            : null;

        $items = $this->model->getAll($idCiclo, $idGrupo, $idGrado);
        $this->jsonSuccess('Inscripciones obtenidas correctamente.', ['items' => $items]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $idAlumno = (int) ($payload['id_alumno'] ?? 0);
        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $idCiclo = (int) ($payload['id_ciclo'] ?? 0);
        $fecha = trim((string) ($payload['fecha_inscripcion'] ?? date('Y-m-d')));
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ACTIVA')));

        $alumno = $idAlumno > 0 ? $this->alumnoModel->findById($idAlumno) : null;
        $grupo = $idGrupo > 0 ? $this->grupoModel->findById($idGrupo) : null;
        $ciclo = $idCiclo > 0 ? $this->cicloModel->findById($idCiclo) : null;

        if (!$alumno || (int) $alumno['activo'] !== 1) {
            $this->jsonError('Selecciona un alumno activo válido.', 422);
        }
        if (!$grupo || (int) $grupo['activo'] !== 1) {
            $this->jsonError('Selecciona un grupo activo válido.', 422);
        }
        if (!$ciclo) {
            $this->jsonError('Selecciona un ciclo escolar válido.', 422);
        }
        if (!Validator::isValidDate($fecha)) {
            $this->jsonError('La fecha de inscripción no es válida.', 422);
        }
        if (!in_array($estado, ['ACTIVA', 'BAJA', 'TRASLADO'], true)) {
            $this->jsonError('Estado de inscripción no válido.', 422);
        }

        // RN-04: Un alumno solo puede estar inscrito en un grado, grupo y ciclo a la vez
        if ($this->model->alumnoInscritoEnCiclo($idAlumno, $idCiclo)) {
            $this->jsonError('El alumno ya se encuentra inscrito en este ciclo escolar (RN-04).', 409);
        }

        $id = $this->model->create($idAlumno, $idGrupo, $idCiclo, $fecha, $estado);
        $this->jsonSuccess('Inscripción registrada correctamente.', ['id_inscripcion' => $id], 201);
    }

    public function update(): void
    {
        $this->requireMethod(['PUT', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_inscripcion'] ?? 0);
        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $fecha = trim((string) ($payload['fecha_inscripcion'] ?? ''));
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ACTIVA')));

        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            $this->jsonError('La inscripción especificada no existe.', 404);
        }

        $grupo = $idGrupo > 0 ? $this->grupoModel->findById($idGrupo) : null;
        if (!$grupo || (int) $grupo['activo'] !== 1) {
            $this->jsonError('Selecciona un grupo activo válido.', 422);
        }
        if (!Validator::isValidDate($fecha)) {
            $this->jsonError('La fecha de inscripción no es válida.', 422);
        }
        if (!in_array($estado, ['ACTIVA', 'BAJA', 'TRASLADO'], true)) {
            $this->jsonError('Estado de inscripción no válido.', 422);
        }

        $this->model->update($id, $idGrupo, $fecha, $estado);
        $this->jsonSuccess('Inscripción actualizada correctamente.');
    }

    public function delete(): void
    {
        $this->requireMethod(['DELETE', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_inscripcion'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('La inscripción especificada no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            $this->jsonError('No se puede eliminar la inscripción porque tiene asistencias o calificaciones registradas. Puedes cambiar su estado a BAJA o TRASLADO.', 409);
        }

        $this->model->delete($id);
        $this->jsonSuccess('Inscripción eliminada correctamente.');
    }
}
