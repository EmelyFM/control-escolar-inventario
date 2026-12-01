<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$currentRoute = $activeRoute ?? 'dashboard/index';
$baseUrl = Validator::escape(BASE_URL);
$isAdmin = Auth::isAdmin();
$isDocente = Auth::isDocente();

$navLink = static function (string $route, string $icon, string $label) use ($currentRoute, $baseUrl): string {
    $activeClass = $currentRoute === $route ? ' active' : '';
    $href = $baseUrl . '/index.php?route=' . urlencode($route);
    return sprintf(
        '<li class="nav-item"><a class="nav-link%s" href="%s" data-route="%s"><i class="bi %s"></i><span>%s</span></a></li>',
        $activeClass,
        Validator::escape($href),
        Validator::escape($route),
        Validator::escape($icon),
        Validator::escape($label)
    );
};
?>
<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
    <div class="offcanvas-header d-lg-none border-bottom border-white border-opacity-25">
        <h5 class="offcanvas-title text-white fw-semibold" id="appSidebarLabel">
            <i class="bi bi-mortarboard-fill me-2"></i><?= Validator::escape(APP_SHORT_NAME) ?>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar"></button>
    </div>

    <div class="sidebar-brand d-none d-lg-flex align-items-center gap-3">
        <span class="sidebar-brand-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </span>
        <div class="lh-sm">
            <div class="fw-bold">Telesecundaria</div>
            <small class="text-white-50">Control Escolar</small>
        </div>
    </div>

    <nav class="py-2">
        <ul class="nav flex-column mb-3">
            <li class="nav-section-title">Principal</li>
            <?= $navLink('dashboard/index', 'bi-speedometer2', 'Panel Principal') ?>

            <?php if ($isAdmin): ?>
                <li class="nav-section-title">Catálogos Institucionales</li>
                <?= $navLink('alumnos/index', 'bi-people-fill', 'Alumnos') ?>
                <?= $navLink('docentes/index', 'bi-person-badge-fill', 'Docentes y Asignaciones') ?>
                <?= $navLink('inscripciones/index', 'bi-card-checklist', 'Inscripciones') ?>
                <?= $navLink('grados/index', 'bi-layers-fill', 'Grados') ?>
                <?= $navLink('grupos/index', 'bi-diagram-3-fill', 'Grupos') ?>
                <?= $navLink('materias/index', 'bi-book-fill', 'Materias') ?>
                <?= $navLink('ciclos/index', 'bi-calendar-range-fill', 'Ciclos Escolares') ?>

                <li class="nav-section-title">Control Académico</li>
                <?= $navLink('asistencias/index', 'bi-calendar-check-fill', 'Asistencias y Excel') ?>
                <?= $navLink('evaluaciones/periodos', 'bi-clock-history', 'Períodos de Evaluación') ?>
                <?= $navLink('calificaciones/index', 'bi-table', 'Consulta Calificaciones') ?>
                <?= $navLink('incidencias/index', 'bi-exclamation-triangle-fill', 'Incidencias Escolares') ?>

                <li class="nav-section-title">Reportes</li>
                <?= $navLink('reportes/estadisticas', 'bi-bar-chart-line-fill', 'Estadísticas') ?>
                <?= $navLink('reportes/boletas', 'bi-file-earmark-pdf-fill', 'Boletas PDF') ?>
            <?php elseif ($isDocente): ?>
                <li class="nav-section-title">Mi Grupo</li>
                <?= $navLink('alumnos/mi-grupo', 'bi-people-fill', 'Lista de Alumnos') ?>
                <?= $navLink('asistencias/pase-lista', 'bi-check2-square', 'Pase de Lista Diario') ?>
                <?= $navLink('asistencias/index', 'bi-calendar3', 'Consultar Asistencias') ?>

                <li class="nav-section-title">Evaluación</li>
                <?= $navLink('evaluaciones/actividades', 'bi-journal-text', 'Actividades Académicas') ?>
                <?= $navLink('calificaciones/index', 'bi-grid-3x3-gap-fill', 'Sábana Calificaciones') ?>
                <?= $navLink('reportes/boletas', 'bi-file-earmark-pdf-fill', 'Boletas PDF') ?>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<div class="app-main">
