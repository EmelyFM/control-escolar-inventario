<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\AlumnoModel;
use App\Models\CicloEscolarModel;
use App\Models\DocenteModel;
use App\Models\IncidenciaModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST de incidencias escolares (exclusivo Administrador, RF-09, RN-10).
 */
final class IncidenciaController extends BaseApiController
{
    private IncidenciaModel $model;
    private CicloEscolarModel $cicloModel;
    private AlumnoModel $alumnoModel;
    private DocenteModel $docenteModel;

    public function __construct()
    {
        $this->model = new IncidenciaModel();
        $this->cicloModel = new CicloEscolarModel();
        $this->alumnoModel = new AlumnoModel();
        $this->docenteModel = new DocenteModel();
    }

    public function index(): ResponseInterface
    {
        $idCicloRaw = $this->request->getGet('id_ciclo');
        $idCiclo = SchoolValidator::isPositiveInt($idCicloRaw) ? (int) $idCicloRaw : null;

        $modalidad = strtoupper(trim((string) ($this->request->getGet('modalidad') ?? '')));
        if (!in_array($modalidad, ['ALUMNO_DOCENTE', 'ALUMNO_ALUMNO'], true)) {
            $modalidad = null;
        }

        $estado = strtoupper(trim((string) ($this->request->getGet('estado') ?? '')));
        if (!in_array($estado, ['ABIERTA', 'EN_SEGUIMIENTO', 'CERRADA'], true)) {
            $estado = null;
        }

        $items = $this->model->getAll($idCiclo, $modalidad, $estado);
        return $this->jsonSuccess('Incidencias obtenidas correctamente.', ['items' => $items]);
    }

    public function show(int $id = 0): ResponseInterface
    {
        $id = $id > 0 ? $id : (int) ($this->request->getGet('id_incidencia') ?? 0);
        $incidencia = $id > 0 ? $this->model->findById($id) : null;
        if (!$incidencia) {
            return $this->jsonError('La incidencia solicitada no existe.', 404);
        }

        return $this->jsonSuccess('Detalle obtenido correctamente.', ['item' => $incidencia]);
    }

    public function create(): ResponseInterface
    {
        $idCiclo = $this->requireCicloActivoId();
        if ($idCiclo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $result = $this->validateAndBuildPayload($this->getPayload(), $idCiclo);
        if (isset($result['error'])) {
            return $this->jsonError($result['error'], 422);
        }

        $id = $this->model->create($result['data'], $result['participantes']);
        return $this->jsonCreated('Incidencia escolar registrada correctamente.', ['id_incidencia' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_incidencia'] ?? 0);
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La incidencia especificada no existe.', 404);
        }

        $result = $this->validateAndBuildPayload($payload, (int) $actual['id_ciclo']);
        if (isset($result['error'])) {
            return $this->jsonError($result['error'], 422);
        }

        $this->model->update($id, $result['data'], $result['participantes']);
        return $this->jsonSuccess('Incidencia escolar actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_incidencia'] ?? 0);
        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('La incidencia especificada no existe.', 404);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Incidencia escolar eliminada correctamente.');
    }

    private function validateAndBuildPayload(array $payload, int $idCiclo): array
    {
        $modalidad = strtoupper(trim((string) ($payload['modalidad'] ?? '')));
        $fecha = trim((string) ($payload['fecha'] ?? ''));
        $descripcion = SchoolValidator::cleanString($payload['descripcion'] ?? '');
        $acuerdos = SchoolValidator::cleanString($payload['acuerdos'] ?? '');
        $compromisos = SchoolValidator::cleanString($payload['compromisos'] ?? '');
        $seguimiento = SchoolValidator::cleanString($payload['seguimiento'] ?? '');
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ABIERTA')));

        if ($idCiclo <= 0 || !$this->cicloModel->findById($idCiclo)) {
            return ['error' => 'Selecciona un ciclo escolar válido.'];
        }
        if (!in_array($modalidad, ['ALUMNO_DOCENTE', 'ALUMNO_ALUMNO'], true)) {
            return ['error' => 'La modalidad debe ser ALUMNO_DOCENTE o ALUMNO_ALUMNO (RN-10).'];
        }
        if (!SchoolValidator::isValidDate($fecha)) {
            return ['error' => 'La fecha de la incidencia no es válida.'];
        }
        if (!SchoolValidator::isValidDescriptiveText($descripcion, 5, 2000)
            || !SchoolValidator::isValidDescriptiveText($acuerdos, 5, 2000)
            || !SchoolValidator::isValidDescriptiveText($compromisos, 5, 2000)
        ) {
            return ['error' => 'Descripción, acuerdos y compromisos son obligatorios y deben contener texto descriptivo válido.'];
        }
        if (!in_array($estado, ['ABIERTA', 'EN_SEGUIMIENTO', 'CERRADA'], true)) {
            return ['error' => 'Estado de incidencia inválido.'];
        }

        $alumnosIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($payload['alumnos'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));
        $docentesIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($payload['docentes'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));

        $participantes = [];

        if ($modalidad === 'ALUMNO_DOCENTE') {
            if ($alumnosIds === [] || $docentesIds === []) {
                return ['error' => 'La modalidad Alumno-Docente requiere seleccionar al menos un alumno y un docente (RN-10).'];
            }
            foreach ($alumnosIds as $idAl) {
                if (!$this->alumnoModel->findById($idAl)) {
                    return ['error' => 'Uno de los alumnos seleccionados no existe.'];
                }
                $participantes[] = [
                    'tipo_participante' => 'ALUMNO',
                    'id_alumno'         => $idAl,
                    'id_docente'        => null,
                    'rol_participacion' => 'ALUMNO_INVOLUCRADO',
                ];
            }
            foreach ($docentesIds as $idDoc) {
                if (!$this->docenteModel->findById($idDoc)) {
                    return ['error' => 'Uno de los docentes seleccionados no existe.'];
                }
                $participantes[] = [
                    'tipo_participante' => 'DOCENTE',
                    'id_alumno'         => null,
                    'id_docente'        => $idDoc,
                    'rol_participacion' => 'DOCENTE_INVOLUCRADO',
                ];
            }
        } else {
            if (count($alumnosIds) < 2) {
                return ['error' => 'La modalidad Alumno-Alumno requiere seleccionar al menos dos alumnos distintos (RN-10).'];
            }
            foreach ($alumnosIds as $idAl) {
                if (!$this->alumnoModel->findById($idAl)) {
                    return ['error' => 'Uno de los alumnos seleccionados no existe.'];
                }
                $participantes[] = [
                    'tipo_participante' => 'ALUMNO',
                    'id_alumno'         => $idAl,
                    'id_docente'        => null,
                    'rol_participacion' => 'INVOLUCRADO',
                ];
            }
        }

        return [
            'data' => [
                'id_ciclo'       => $idCiclo,
                'modalidad'      => $modalidad,
                'fecha'          => $fecha,
                'descripcion'    => $descripcion,
                'acuerdos'       => $acuerdos,
                'compromisos'    => $compromisos,
                'seguimiento'    => $seguimiento !== '' ? $seguimiento : null,
                'estado'         => $estado,
                'registrado_por' => (int) $this->currentIdUsuario(),
            ],
            'participantes' => $participantes,
        ];
    }
}
