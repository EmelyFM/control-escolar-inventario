<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\CalificacionModel;
use App\Models\DocenteModel;
use App\Models\EvaluacionModel;
use App\Models\MateriaModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador REST de sábana de calificaciones y promedios por parcial/unidad (RF-07, RN-05, RN-09).
 */
final class CalificacionController extends BaseApiController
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

    public function sabana(): ResponseInterface
    {
        $idMateria = (int) ($this->request->getGet('id_materia') ?? 0);
        $idPeriodo = (int) ($this->request->getGet('id_periodo') ?? 0);

        if ($idMateria <= 0 || $idPeriodo <= 0) {
            return $this->jsonError('Selecciona una materia y un período de evaluación.', 422);
        }

        $materia = $this->materiaModel->findById($idMateria);
        if (!$materia) {
            return $this->jsonError('La materia especificada no existe.', 404);
        }

        $validacionPeriodo = $this->evaluacionModel->validarPeriodoAutorizado($idPeriodo);
        if (!$validacionPeriodo['periodo']) {
            return $this->jsonError('El período de evaluación especificado no existe.', 404);
        }

        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
            if (!$asignacion) {
                return $this->jsonError('No tienes un grupo titular asignado en el ciclo activo.', 403);
            }

            if ((int) $materia['id_grado'] !== (int) $asignacion['id_grado']) {
                return $this->jsonError('La materia seleccionada no corresponde al grado de tu grupo titular (RN-05).', 403);
            }

            $idGrupo = (int) $asignacion['id_grupo'];
            $idCiclo = (int) $asignacion['id_ciclo'];
            $editable = $validacionPeriodo['autorizado'];
            $motivoBloqueo = $validacionPeriodo['autorizado'] ? '' : $validacionPeriodo['motivo'];
        } else {
            $idGrupo = (int) ($this->request->getGet('id_grupo') ?? 0);
            $idCiclo = (int) ($this->request->getGet('id_ciclo') ?? 0);
            if ($idGrupo <= 0 || $idCiclo <= 0) {
                return $this->jsonError('Selecciona ciclo escolar y grupo.', 422);
            }
            $editable = false;
            $motivoBloqueo = 'Modo consulta de Dirección (la captura corresponde al docente titular).';
        }

        $sabana = $this->model->getSabana($idGrupo, $idCiclo, $idMateria, $idPeriodo);

        return $this->jsonSuccess('Sábana de calificaciones cargada correctamente.', [
            'sabana'         => $sabana,
            'periodo'        => $validacionPeriodo['periodo'],
            'editable'       => $editable,
            'motivo_bloqueo' => $motivoBloqueo,
        ]);
    }

    public function guardarSabana(): ResponseInterface
    {
        $idDocente = $this->currentIdDocente();
        $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
        if (!$asignacion) {
            return $this->jsonError('No tienes un grupo titular asignado en el ciclo activo.', 403);
        }

        $payload = $this->getPayload();
        $idMateria = (int) ($payload['id_materia'] ?? 0);
        $idPeriodo = (int) ($payload['id_periodo'] ?? 0);
        $calificaciones = $payload['calificaciones'] ?? null;

        $materia = $idMateria > 0 ? $this->materiaModel->findById($idMateria) : null;
        if (!$materia || (int) $materia['id_grado'] !== (int) $asignacion['id_grado']) {
            return $this->jsonError('La materia seleccionada no corresponde al grado de tu grupo (RN-05).', 403);
        }

        $validacionPeriodo = $this->evaluacionModel->validarPeriodoAutorizado($idPeriodo);
        if (!$validacionPeriodo['autorizado']) {
            return $this->jsonError($validacionPeriodo['motivo'], 403);
        }

        if (!is_array($calificaciones) || $calificaciones === []) {
            return $this->jsonError('No se enviaron calificaciones para guardar.', 422);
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
                return $this->jsonError('Se detectó un alumno que no pertenece a tu grupo activo.', 403);
            }
            if (!in_array($idAct, $actividadesValidas, true)) {
                return $this->jsonError('Se detectó una actividad que no corresponde a tu grupo, materia o período.', 403);
            }
            if (!SchoolValidator::isDecimalInRange($valor, 0.0, 10.0)) {
                return $this->jsonError('Todas las calificaciones deben ser numéricas entre 0.00 y 10.00 (máximo 2 decimales).', 422);
            }

            $limpios[] = [
                'id_inscripcion' => $idInsc,
                'id_actividad'   => $idAct,
                'calificacion'   => (float) $valor,
            ];
        }

        $guardadas = $this->model->guardarSabana($limpios);
        $sabanaActualizada = $this->model->getSabana($idGrupo, $idCiclo, $idMateria, $idPeriodo);

        return $this->jsonSuccess("Se guardaron {$guardadas} calificación(es) y se actualizaron los promedios.", [
            'guardadas' => $guardadas,
            'sabana'    => $sabanaActualizada,
        ]);
    }
}
