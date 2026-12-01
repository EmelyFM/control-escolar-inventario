<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador de sábana de calificaciones y promedios por parcial/unidad (RF-07, RN-05, RN-09).
 */
final class CalificacionController extends Controller
{
    private CalificacionModel $model;
    private EvaluacionModel $evaluacionModel;
    private DocenteModel $docenteModel;
    private MateriaModel $materiaModel;

    public function __construct()
    {
        $this->model = new CalificacionModel();
        $this->evaluacionModel = new EvaluacionModel();
        $this->docenteModel = new DocenteModel();
        $this->materiaModel = new MateriaModel();
    }

    public function index(): void
    {
        $this->requireRole(['ADMIN', 'DOCENTE']);

        $asignacion = null;
        if (Auth::isDocente() && Auth::idDocente()) {
            $asignacion = $this->docenteModel->getAsignacionActivaByDocente(Auth::idDocente());
        }

        $this->render('calificaciones/index', [
            'pageTitle'   => Auth::isDocente() ? 'Sábana de Calificaciones' : 'Consulta de Calificaciones',
            'activeRoute' => 'calificaciones/index',
            'isAdmin'     => Auth::isAdmin(),
            'asignacion'  => $asignacion,
            'pageScripts' => ['public/js/modules/calificaciones.js'],
        ]);
    }

    /**
     * Devuelve la estructura de tabla tipo sábana (alumnos x actividades + promedios reales).
     */
    public function sabana(): void
    {
        $this->requireMethod('GET');
        $this->requireRole(['ADMIN', 'DOCENTE']);

        $idMateria = isset($_GET['id_materia']) ? (int) $_GET['id_materia'] : 0;
        $idPeriodo = isset($_GET['id_periodo']) ? (int) $_GET['id_periodo'] : 0;

        if ($idMateria <= 0 || $idPeriodo <= 0) {
            $this->jsonError('Selecciona una materia y un período de evaluación.', 422);
        }

        $materia = $this->materiaModel->findById($idMateria);
        if (!$materia) {
            $this->jsonError('La materia especificada no existe.', 404);
        }

        $validacionPeriodo = $this->evaluacionModel->validarPeriodoAutorizado($idPeriodo);
        if (!$validacionPeriodo['periodo']) {
            $this->jsonError('El período de evaluación especificado no existe.', 404);
        }

        if (Auth::isDocente()) {
            $idDocente = Auth::idDocente();
            $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
            if (!$asignacion) {
                $this->jsonError('No tienes un grupo titular asignado en el ciclo activo.', 403);
            }

            // RN-05: Verificar que la materia corresponda al grado del docente
            if ((int) $materia['id_grado'] !== (int) $asignacion['id_grado']) {
                $this->jsonError('La materia seleccionada no corresponde al grado de tu grupo titular (RN-05).', 403);
            }

            $idGrupo = (int) $asignacion['id_grupo'];
            $idCiclo = (int) $asignacion['id_ciclo'];
            $editable = $validacionPeriodo['autorizado'];
            $motivoBloqueo = $validacionPeriodo['autorizado'] ? '' : $validacionPeriodo['motivo'];
        } else {
            $idGrupo = isset($_GET['id_grupo']) ? (int) $_GET['id_grupo'] : 0;
            $idCiclo = isset($_GET['id_ciclo']) ? (int) $_GET['id_ciclo'] : 0;
            if ($idGrupo <= 0 || $idCiclo <= 0) {
                $this->jsonError('Selecciona ciclo escolar y grupo.', 422);
            }
            $editable = false;
            $motivoBloqueo = 'Modo consulta de Dirección (la captura corresponde al docente titular).';
        }

        $sabana = $this->model->getSabana($idGrupo, $idCiclo, $idMateria, $idPeriodo);

        $this->jsonSuccess('Sábana de calificaciones cargada correctamente.', [
            'sabana'         => $sabana,
            'periodo'        => $validacionPeriodo['periodo'],
            'editable'       => $editable,
            'motivo_bloqueo' => $motivoBloqueo,
        ]);
    }

    /**
     * Guarda calificaciones capturadas en la sábana validando período autorizado (RN-09).
     */
    public function guardarSabana(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('DOCENTE');
        $this->verifyCsrf();

        $idDocente = Auth::idDocente();
        $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
        if (!$asignacion) {
            $this->jsonError('No tienes un grupo titular asignado en el ciclo activo.', 403);
        }

        $payload = $this->getPayload();
        $idMateria = (int) ($payload['id_materia'] ?? 0);
        $idPeriodo = (int) ($payload['id_periodo'] ?? 0);
        $calificaciones = $payload['calificaciones'] ?? null;

        // RN-05
        $materia = $idMateria > 0 ? $this->materiaModel->findById($idMateria) : null;
        if (!$materia || (int) $materia['id_grado'] !== (int) $asignacion['id_grado']) {
            $this->jsonError('La materia seleccionada no corresponde al grado de tu grupo (RN-05).', 403);
        }

        // RN-09
        $validacionPeriodo = $this->evaluacionModel->validarPeriodoAutorizado($idPeriodo);
        if (!$validacionPeriodo['autorizado']) {
            $this->jsonError($validacionPeriodo['motivo'], 403);
        }

        if (!is_array($calificaciones) || $calificaciones === []) {
            $this->jsonError('No se enviaron calificaciones para guardar.', 422);
        }

        $idAsignacion = (int) $asignacion['id_asignacion'];
        $idGrupo = (int) $asignacion['id_grupo'];
        $idCiclo = (int) $asignacion['id_ciclo'];

        $actividadesValidas = $this->model->getActividadesIdsValidas($idAsignacion, $idMateria, $idPeriodo);
        $inscripcionesValidas = $this->model->getInscripcionesActivasIds($idGrupo, $idCiclo);

        $limpios = [];
        foreach ($calificaciones as $item) {
            $idInsc = (int) ($item['id_inscripcion'] ?? 0);
            $idAct = (int) ($item['id_actividad'] ?? 0);
            $valor = $item['calificacion'] ?? null;

            if (!in_array($idInsc, $inscripcionesValidas, true)) {
                $this->jsonError('Se detectó un alumno que no pertenece a tu grupo activo.', 403);
            }
            if (!in_array($idAct, $actividadesValidas, true)) {
                $this->jsonError('Se detectó una actividad que no corresponde a tu grupo, materia o período.', 403);
            }
            if (!Validator::isDecimalInRange($valor, 0.0, 10.0)) {
                $this->jsonError('Todas las calificaciones deben ser numéricas entre 0.00 y 10.00 (máximo 2 decimales).', 422);
            }

            $limpios[] = [
                'id_inscripcion' => $idInsc,
                'id_actividad'   => $idAct,
                'calificacion'   => (float) $valor,
            ];
        }

        $guardadas = $this->model->guardarSabana($limpios);
        $sabanaActualizada = $this->model->getSabana($idGrupo, $idCiclo, $idMateria, $idPeriodo);

        $this->jsonSuccess("Se guardaron {$guardadas} calificación(es) y se actualizaron los promedios.", [
            'guardadas' => $guardadas,
            'sabana'    => $sabanaActualizada,
        ]);
    }
}
