<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\ReporteModel;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador del panel principal (Dashboard) adaptado al rol del usuario.
 */
final class DashboardController extends BaseApiController
{
    private UsuarioModel $usuarioModel;
    private ReporteModel $reporteModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        $this->reporteModel = new ReporteModel();
    }

    public function resumen(): ResponseInterface
    {
        $cicloActivo = $this->usuarioModel->getCicloActivo();
        $periodoActivo = $this->usuarioModel->getPeriodoActivo(
            $cicloActivo ? (int) $cicloActivo['id_ciclo'] : null
        );

        if ($this->isAdmin()) {
            $data = $this->reporteModel->getDashboardAdmin();
            return $this->jsonSuccess('Resumen institucional obtenido correctamente.', [
                'rol'           => 'ADMIN',
                'cicloActivo'   => $cicloActivo,
                'periodoActivo' => $periodoActivo,
                'resumen'       => $data,
            ]);
        }

        $idDocente = $this->currentIdDocente();
        if (!$idDocente) {
            return $this->jsonSuccess('Sin perfil docente vinculado.', [
                'rol'           => 'DOCENTE',
                'cicloActivo'   => $cicloActivo,
                'periodoActivo' => $periodoActivo,
                'resumen'       => null,
            ]);
        }

        $data = $this->reporteModel->getDashboardDocente($idDocente);
        return $this->jsonSuccess('Resumen docente obtenido correctamente.', [
            'rol'           => 'DOCENTE',
            'cicloActivo'   => $cicloActivo,
            'periodoActivo' => $periodoActivo,
            'resumen'       => $data,
        ]);
    }
}
