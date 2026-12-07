<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\CicloEscolarModel;
use App\Models\DocenteModel;
use App\Models\GrupoModel;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST de docentes y asignaciones titulares por ciclo escolar (RN-02, RN-03, RN-06).
 */
final class DocenteController extends BaseApiController
{
    private DocenteModel $model;
    private GrupoModel $grupoModel;
    private CicloEscolarModel $cicloModel;
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->model = new DocenteModel();
        $this->grupoModel = new GrupoModel();
        $this->cicloModel = new CicloEscolarModel();
        $this->usuarioModel = new UsuarioModel();
    }

    public function index(): ResponseInterface
    {
        $onlyActive = $this->request->getGet('activos') === '1';
        $items = $this->model->getAll($onlyActive);
        return $this->jsonSuccess('Docentes obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = SchoolValidator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = SchoolValidator::cleanString($payload['apellido_materno'] ?? '');

        if (!SchoolValidator::isOnlyLetters($nombre, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            return $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras (RN-02).', 422);
        }

        $id = $this->model->create($nombre, $apellidoPaterno, $apellidoMaterno);
        return $this->jsonCreated('Docente registrado correctamente.', ['id_docente' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_docente'] ?? 0);
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = SchoolValidator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = SchoolValidator::cleanString($payload['apellido_materno'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El docente especificado no existe.', 404);
        }

        if (!SchoolValidator::isOnlyLetters($nombre, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            return $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras.', 422);
        }

        $this->model->update($id, $nombre, $apellidoPaterno, $apellidoMaterno, $activo);
        return $this->jsonSuccess('Docente actualizado correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_docente'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El docente especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar el docente porque tiene asignaciones, asistencias o incidencias registradas.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Docente eliminado correctamente.');
    }

    public function crearCuenta(int $idDocente = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $idDocente = $idDocente > 0 ? $idDocente : (int) ($payload['id_docente'] ?? 0);
        $username = strtolower(SchoolValidator::cleanString($payload['username'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        $docente = $idDocente > 0 ? $this->model->findById($idDocente) : null;
        if (!$docente) {
            return $this->jsonError('El docente especificado no existe.', 404);
        }

        if (!empty($docente['id_usuario'])) {
            return $this->jsonError('Este docente ya cuenta con un usuario vinculado.', 409);
        }

        if (!preg_match('/^[a-z0-9._-]{4,30}$/', $username)) {
            return $this->jsonError('El nombre de usuario debe tener entre 4 y 30 caracteres alfanuméricos sin espacios.', 422);
        }

        if (strlen($password) < 6) {
            return $this->jsonError('La contraseña debe tener al menos 6 caracteres.', 422);
        }

        if ($this->usuarioModel->findByUsername($username)) {
            return $this->jsonError('El nombre de usuario ya está en uso.', 409);
        }

        $nombreCompleto = trim($docente['nombre'] . ' ' . $docente['apellido_paterno'] . ' ' . $docente['apellido_materno']);
        $idUsuario = $this->usuarioModel->create([
            'username'        => $username,
            'password'        => $password,
            'rol'             => 'DOCENTE',
            'nombre_completo' => $nombreCompleto,
            'activo'          => 1,
        ]);

        $this->model->vincularUsuario($idDocente, $idUsuario);
        return $this->jsonCreated('Cuenta de acceso creada y vinculada al docente.', ['id_usuario' => $idUsuario]);
    }

    public function listAsignaciones(): ResponseInterface
    {
        $idCicloRaw = $this->request->getGet('id_ciclo');
        $idCiclo = SchoolValidator::isPositiveInt($idCicloRaw) ? (int) $idCicloRaw : null;

        $items = $this->model->getAsignaciones($idCiclo);
        return $this->jsonSuccess('Asignaciones obtenidas correctamente.', ['items' => $items]);
    }

    public function createAsignacion(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idDocente = (int) ($payload['id_docente'] ?? 0);
        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $idCiclo = $this->requireCicloActivoId();
        if ($idCiclo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $docente = $idDocente > 0 ? $this->model->findById($idDocente) : null;
        $grupo = $idGrupo > 0 ? $this->grupoModel->findById($idGrupo) : null;
        $ciclo = $idCiclo > 0 ? $this->cicloModel->findById($idCiclo) : null;

        if (!$docente || (int) $docente['activo'] !== 1) {
            return $this->jsonError('Selecciona un docente activo válido.', 422);
        }
        if (!$grupo || (int) $grupo['activo'] !== 1) {
            return $this->jsonError('Selecciona un grupo activo válido.', 422);
        }
        if (!$ciclo) {
            return $this->jsonError('Selecciona un ciclo escolar válido.', 422);
        }

        if ($this->model->docenteTieneGrupoActivo($idDocente, $idCiclo)) {
            return $this->jsonError('Este docente ya tiene un grado y grupo titular activo en el ciclo seleccionado (RN-03).', 409);
        }

        if ($this->model->grupoTieneDocenteActivo($idGrupo, $idCiclo)) {
            return $this->jsonError('El grupo seleccionado ya tiene un docente titular asignado en este ciclo escolar (RN-03).', 409);
        }

        $id = $this->model->crearAsignacion($idDocente, $idGrupo, $idCiclo);
        return $this->jsonCreated('Docente asignado al grupo correctamente.', ['id_asignacion' => $id]);
    }

    public function desactivarAsignacion(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_asignacion'] ?? 0);

        if ($id <= 0 || !$this->model->findAsignacionById($id)) {
            return $this->jsonError('La asignación especificada no existe.', 404);
        }

        $this->model->desactivarAsignacion($id);
        return $this->jsonSuccess('Asignación desactivada correctamente.');
    }

    public function deleteAsignacion(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_asignacion'] ?? 0);

        if ($id <= 0 || !$this->model->findAsignacionById($id)) {
            return $this->jsonError('La asignación especificada no existe.', 404);
        }

        if ($this->model->asignacionHasDependencies($id)) {
            return $this->jsonError('No se puede eliminar la asignación porque tiene actividades académicas asociadas. Puedes desactivarla en su lugar.', 409);
        }

        $this->model->eliminarAsignacion($id);
        return $this->jsonSuccess('Asignación eliminada correctamente.');
    }
}
