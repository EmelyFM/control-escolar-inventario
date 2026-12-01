<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador del panel principal (Dashboard) adaptado al rol del usuario.
 */
final class DashboardController extends Controller
{
    private UsuarioModel $usuarioModel;
    private ReporteModel $reporteModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        $this->reporteModel = new ReporteModel();
    }

    /**
     * Muestra la pantalla principal según el rol autenticado (ADMIN o DOCENTE).
     */
    public function index(): void
    {
        $this->requireAuth();

        $user = Auth::user();
        $cicloActivo = $this->usuarioModel->getCicloActivo();
        $periodoActivo = $this->usuarioModel->getPeriodoActivo(
            $cicloActivo ? (int) $cicloActivo['id_ciclo'] : null
        );

        $this->render('dashboard/index', [
            'pageTitle'     => 'Panel Principal',
            'activeRoute'   => 'dashboard/index',
            'user'          => $user,
            'cicloActivo'   => $cicloActivo,
            'periodoActivo' => $periodoActivo,
            'pageScripts'   => ['public/js/modules/dashboard.js'],
        ]);
    }

    /**
     * Devuelve indicadores y datos reales para gráficas del Dashboard según rol.
     */
    public function resumen(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        if (Auth::isAdmin()) {
            $data = $this->reporteModel->getDashboardAdmin();
            $this->jsonSuccess('Resumen institucional obtenido correctamente.', [
                'rol'     => 'ADMIN',
                'resumen' => $data,
            ]);
        }

        $idDocente = Auth::idDocente();
        if (!$idDocente) {
            $this->jsonSuccess('Sin perfil docente vinculado.', [
                'rol'     => 'DOCENTE',
                'resumen' => null,
            ]);
        }

        $data = $this->reporteModel->getDashboardDocente($idDocente);
        $this->jsonSuccess('Resumen docente obtenido correctamente.', [
            'rol'     => 'DOCENTE',
            'resumen' => $data,
        ]);
    }
}
