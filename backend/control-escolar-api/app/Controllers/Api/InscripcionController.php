<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\AlumnoModel;
use App\Models\CicloEscolarModel;
use App\Models\GrupoModel;
use App\Models\InscripcionModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST de inscripciones estudiantiles (RN-04, RN-06).
 */
final class InscripcionController extends BaseApiController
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

    public function index(): ResponseInterface
    {
        $idCicloRaw = $this->request->getGet('id_ciclo');
        $idGradoRaw = $this->request->getGet('id_grado');
        $idGrupoRaw = $this->request->getGet('id_grupo');

        $idCiclo = SchoolValidator::isPositiveInt($idCicloRaw) ? (int) $idCicloRaw : null;
        $idGrado = SchoolValidator::isPositiveInt($idGradoRaw) ? (int) $idGradoRaw : null;
        $idGrupo = SchoolValidator::isPositiveInt($idGrupoRaw) ? (int) $idGrupoRaw : null;

        $items = $this->model->getAll($idCiclo, $idGrupo, $idGrado);
        return $this->jsonSuccess('Inscripciones obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $idCiclo = $this->requireCicloActivoId();
        if ($idCiclo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $fecha = trim((string) ($payload['fecha_inscripcion'] ?? date('Y-m-d')));
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ACTIVA')));

        $rawAlumnos = $payload['alumnos'] ?? null;
        if (is_array($rawAlumnos)) {
            $idsAlumnos = array_values(array_unique(array_filter(
                array_map('intval', $rawAlumnos),
                static fn (int $id): bool => $id > 0
            )));
        } else {
            $singleId = (int) ($payload['id_alumno'] ?? 0);
            $idsAlumnos = $singleId > 0 ? [$singleId] : [];
        }

        if ($idsAlumnos === []) {
            return $this->jsonError('Selecciona al menos un alumno activo para inscribir.', 422);
        }

        $grupo = $idGrupo > 0 ? $this->grupoModel->findById($idGrupo) : null;
        $ciclo = $idCiclo > 0 ? $this->cicloModel->findById($idCiclo) : null;

        if (!$grupo || (int) $grupo['activo'] !== 1) {
            return $this->jsonError('Selecciona un grupo activo válido.', 422);
        }
        if (!$ciclo) {
            return $this->jsonError('Selecciona un ciclo escolar válido.', 422);
        }
        if (!SchoolValidator::isValidDate($fecha)) {
            return $this->jsonError('La fecha de inscripción no es válida.', 422);
        }
        if (!in_array($estado, ['ACTIVA', 'BAJA', 'TRASLADO'], true)) {
            return $this->jsonError('Estado de inscripción no válido.', 422);
        }

        foreach ($idsAlumnos as $idAl) {
            $al = $this->alumnoModel->findById($idAl);
            if (!$al || (int) $al['activo'] !== 1) {
                return $this->jsonError('Uno de los alumnos seleccionados no existe o se encuentra inactivo.', 422);
            }
        }

        if (count($idsAlumnos) === 1) {
            $idAlumno = $idsAlumnos[0];
            if ($this->model->alumnoInscritoEnCiclo($idAlumno, $idCiclo)) {
                return $this->jsonError('El alumno ya se encuentra inscrito en este ciclo escolar (RN-04).', 409);
            }
            $id = $this->model->create($idAlumno, $idGrupo, $idCiclo, $fecha, $estado);
            return $this->jsonCreated('Inscripción registrada correctamente.', [
                'id_inscripcion' => $id,
                'insertados'     => 1,
                'omitidos'       => 0,
            ]);
        }

        $resultado = $this->model->createMasivo($idsAlumnos, $idGrupo, $idCiclo, $fecha, $estado);
        if ($resultado['insertados'] === 0) {
            return $this->jsonError('Todos los alumnos seleccionados ya estaban inscritos en el ciclo escolar activo (RN-04).', 409);
        }

        $msg = "Se inscribieron {$resultado['insertados']} alumno(s) correctamente en {$grupo['grado_nombre']} \"{$grupo['nombre']}\".";
        if ($resultado['omitidos'] > 0) {
            $msg .= " ({$resultado['omitidos']} omitido(s) por ya tener inscripción en el ciclo activo).";
        }

        return $this->jsonCreated($msg, $resultado);
    }

    public function candidatosPromocion(): ResponseInterface
    {
        $idCicloActivo = $this->requireCicloActivoId();
        if ($idCicloActivo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $cicloPrevio = $this->cicloModel->getPrevioAlActivo();
        if (!$cicloPrevio) {
            return $this->jsonError('No existe un ciclo escolar previo al ciclo activo para realizar la promoción.', 422);
        }

        $idCicloOrigen = (int) $cicloPrevio['id_ciclo'];
        $idGrupoRaw = $this->request->getGet('id_grupo_origen');
        $idGrupoOrigen = SchoolValidator::isPositiveInt($idGrupoRaw) ? (int) $idGrupoRaw : 0;

        $grupoOrigen = $idGrupoOrigen > 0 ? $this->grupoModel->findById($idGrupoOrigen) : null;
        if (!$grupoOrigen) {
            return $this->jsonError('Selecciona un grupo origen válido.', 422);
        }

        $siguienteNumeroGrado = ((int) $grupoOrigen['numero_grado']) + 1;
        $gruposActivos = $this->grupoModel->getAll(null, true);
        $gruposSiguienteGrado = array_values(array_filter(
            $gruposActivos,
            static fn (array $g): bool => (int) $g['numero_grado'] === $siguienteNumeroGrado
        ));

        $esUltimoGrado = $gruposSiguienteGrado === [];
        $grupoSugerido = null;
        if (!$esUltimoGrado) {
            foreach ($gruposSiguienteGrado as $g) {
                if (strtoupper((string) $g['nombre']) === strtoupper((string) $grupoOrigen['nombre'])) {
                    $grupoSugerido = $g;
                    break;
                }
            }
            if ($grupoSugerido === null) {
                $grupoSugerido = $gruposSiguienteGrado[0];
            }
        }

        $items = $this->model->getCandidatosPromocion($idCicloOrigen, $idGrupoOrigen, $idCicloActivo);
        $yaInscritosOcultos = $this->model->countYaInscritosDeGrupoOrigen($idCicloOrigen, $idGrupoOrigen, $idCicloActivo);

        return $this->jsonSuccess('Candidatos obtenidos correctamente.', [
            'items'                => $items,
            'ya_inscritos_ocultos' => $yaInscritosOcultos,
            'ciclo_previo'         => $cicloPrevio,
            'grupo_origen'         => $grupoOrigen,
            'es_ultimo_grado'      => $esUltimoGrado,
            'id_grado_sugerido'    => $grupoSugerido ? (int) $grupoSugerido['id_grado'] : null,
            'id_grupo_sugerido'    => $grupoSugerido ? (int) $grupoSugerido['id_grupo'] : null,
            'grupo_sugerido_desc'  => $grupoSugerido ? "{$grupoSugerido['grado_nombre']} \"{$grupoSugerido['nombre']}\"" : null,
        ]);
    }

    public function promover(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idCicloActivo = $this->requireCicloActivoId();
        if ($idCicloActivo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $accion = strtoupper(trim((string) ($payload['accion'] ?? 'PROMOVER')));
        $fecha = trim((string) ($payload['fecha_inscripcion'] ?? date('Y-m-d')));

        $idsAlumnos = array_values(array_unique(array_filter(
            array_map('intval', (array) ($payload['alumnos'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));

        if ($idsAlumnos === []) {
            return $this->jsonError('Selecciona al menos un alumno de la lista.', 422);
        }

        if (!in_array($accion, ['PROMOVER', 'EGRESAR'], true)) {
            return $this->jsonError('Acción de promoción no válida.', 422);
        }

        if ($accion === 'EGRESAR') {
            $egresados = $this->model->egresarAlumnosMasivo($idsAlumnos, $idCicloActivo);
            return $this->jsonSuccess(
                "Egreso procesado correctamente: {$egresados} alumno(s) dados de baja por conclusión de estudios.",
                ['egresados' => $egresados]
            );
        }

        $idGrupoDestino = (int) ($payload['id_grupo_destino'] ?? 0);
        $grupoDestino = $idGrupoDestino > 0 ? $this->grupoModel->findById($idGrupoDestino) : null;
        if (!$grupoDestino || (int) $grupoDestino['activo'] !== 1) {
            return $this->jsonError('Selecciona un grupo destino activo válido.', 422);
        }

        $idCicloDestino = !empty($payload['id_ciclo_destino'])
            ? (int) $payload['id_ciclo_destino']
            : $idCicloActivo;
        if (!$this->cicloModel->findById($idCicloDestino)) {
            return $this->jsonError('Selecciona un ciclo escolar destino válido.', 422);
        }

        $actualizarSiExiste = array_key_exists('actualizar_si_existe', $payload)
            ? (bool) $payload['actualizar_si_existe']
            : true;

        if (!SchoolValidator::isValidDate($fecha)) {
            return $this->jsonError('La fecha de reinscripción no es válida.', 422);
        }

        foreach ($idsAlumnos as $idAl) {
            $al = $this->alumnoModel->findById($idAl);
            if (!$al || (int) $al['activo'] !== 1) {
                return $this->jsonError('Uno de los alumnos seleccionados no existe o está inactivo.', 422);
            }
        }

        $res = $this->model->promoverMasivo($idsAlumnos, $idGrupoDestino, $idCicloDestino, $fecha, $actualizarSiExiste);
        $totalProcesados = $res['insertados'] + $res['actualizados'];
        if ($totalProcesados === 0) {
            return $this->jsonError('Los alumnos seleccionados ya contaban con inscripción en el ciclo escolar destino.', 409);
        }

        $msg = "Promoción completada: {$totalProcesados} alumno(s) promovido(s) a {$grupoDestino['grado_nombre']} \"{$grupoDestino['nombre']}\".";
        if ($res['omitidos'] > 0) {
            $msg .= " ({$res['omitidos']} omitido(s)).";
        }

        return $this->jsonCreated($msg, $res);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_inscripcion'] ?? 0);
        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $fecha = trim((string) ($payload['fecha_inscripcion'] ?? ''));
        $estado = strtoupper(trim((string) ($payload['estado'] ?? 'ACTIVA')));

        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La inscripción especificada no existe.', 404);
        }

        $grupo = $idGrupo > 0 ? $this->grupoModel->findById($idGrupo) : null;
        if (!$grupo || (int) $grupo['activo'] !== 1) {
            return $this->jsonError('Selecciona un grupo activo válido.', 422);
        }
        if (!SchoolValidator::isValidDate($fecha)) {
            return $this->jsonError('La fecha de inscripción no es válida.', 422);
        }
        if (!in_array($estado, ['ACTIVA', 'BAJA', 'TRASLADO'], true)) {
            return $this->jsonError('Estado de inscripción no válido.', 422);
        }

        $this->model->update($id, $idGrupo, $fecha, $estado);
        return $this->jsonSuccess('Inscripción actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_inscripcion'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('La inscripción especificada no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar la inscripción porque tiene asistencias o calificaciones registradas. Puedes cambiar su estado a BAJA o TRASLADO.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Inscripción eliminada correctamente.');
    }
}
