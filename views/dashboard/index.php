<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$nombre = Validator::escape($user['nombre_completo'] ?? '');
$rol = (string) ($user['rol'] ?? '');
$asignacion = $user['asignacion'] ?? null;
$baseUrl = Validator::escape(BASE_URL);
?>

<div class="row g-3 mb-4" id="dashboardRoot" data-rol="<?= Validator::escape($rol) ?>">
    <div class="col-12">
        <div class="card card-inst">
            <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 class="h4 fw-bold mb-1 text-dark">
                        Bienvenido(a), <?= $nombre ?>
                    </h2>
                    <p class="text-muted mb-0">
                        <?php if ($rol === 'ADMIN'): ?>
                            Panel institucional de Dirección &middot; Indicadores en tiempo real desde MySQL.
                        <?php else: ?>
                            Panel académico docente &middot; Resumen en tiempo real de tu grupo titular.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="text-md-end">
                    <span class="badge <?= $rol === 'ADMIN' ? 'badge-role-admin' : 'badge-role-docente' ?> fs-6 px-3 py-2">
                        <i class="bi <?= $rol === 'ADMIN' ? 'bi-shield-check' : 'bi-person-workspace' ?> me-1"></i>
                        <?= $rol === 'ADMIN' ? 'Administrador / Director' : 'Docente Titular' ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tarjetas de estado del ciclo / período / rol -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Ciclo Escolar Activo</div>
                    <div class="h5 fw-bold mb-0 mt-1">
                        <?= $cicloActivo ? Validator::escape($cicloActivo['nombre']) : 'No configurado' ?>
                    </div>
                    <?php if ($cicloActivo): ?>
                        <small class="text-muted">
                            <?= Validator::escape($cicloActivo['fecha_inicio']) ?> al <?= Validator::escape($cicloActivo['fecha_fin']) ?>
                        </small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-calendar-range"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card kpi-card kpi-success h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Período de Evaluación</div>
                    <div class="h5 fw-bold mb-0 mt-1">
                        <?= $periodoActivo ? Validator::escape($periodoActivo['nombre']) : 'Cerrado / Fuera de rango' ?>
                    </div>
                    <?php if ($periodoActivo): ?>
                        <small class="text-success fw-semibold">
                            Habilitado hasta <?= Validator::escape($periodoActivo['fecha_fin']) ?>
                        </small>
                    <?php else: ?>
                        <small class="text-muted">Sin ventana de captura abierta hoy</small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card kpi-card kpi-accent h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <?php if ($rol === 'DOCENTE'): ?>
                        <div class="text-muted small fw-semibold text-uppercase">Mi Grupo Asignado</div>
                        <div class="h5 fw-bold mb-0 mt-1">
                            <?php if ($asignacion): ?>
                                <?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;
                            <?php else: ?>
                                Sin grupo asignado
                            <?php endif; ?>
                        </div>
                        <small class="text-muted" id="docenteListaHoyInfo">Verificando estado del día...</small>
                    <?php else: ?>
                        <div class="text-muted small fw-semibold text-uppercase">Incidencias Pendientes</div>
                        <div class="h3 fw-bold text-danger mb-0 mt-1" id="kpiAdminIncidencias">-</div>
                        <small class="text-muted">Abiertas o en seguimiento</small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi <?= $rol === 'DOCENTE' ? 'bi-diagram-3' : 'bi-exclamation-triangle' ?>"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KPIs dinámicos reales cargados vía Fetch API -->
<div class="row g-3 mb-4" id="dashKpisRow">
    <?php if ($rol === 'ADMIN'): ?>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Alumnos Activos</div>
                <div class="h3 fw-bold text-primary mb-0" id="kpiAdminAlumnos">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Docentes Activos</div>
                <div class="h3 fw-bold text-dark mb-0" id="kpiAdminDocentes">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Inscripciones Ciclo</div>
                <div class="h3 fw-bold text-success mb-0" id="kpiAdminInscripciones">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Promedio General</div>
                <div class="h3 fw-bold text-danger mb-0" id="kpiAdminPromedio">-</div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Alumnos en Mi Grupo</div>
                <div class="h3 fw-bold text-primary mb-0" id="kpiDocAlumnos">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Actividades Registradas</div>
                <div class="h3 fw-bold text-dark mb-0" id="kpiDocActividades">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Aprobados Grupo</div>
                <div class="h3 fw-bold text-success mb-0" id="kpiDocAprobados">-</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-inst p-3">
                <div class="small text-muted fw-semibold">Promedio Grupo</div>
                <div class="h3 fw-bold text-danger mb-0" id="kpiDocPromedio">-</div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Gráficas Chart.js reales -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">
                <?= $rol === 'ADMIN' ? 'Aprobación Escolar (Ciclo Activo)' : 'Resumen de Asistencias del Grupo' ?>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 250px;">
                <canvas id="dashChartLeft"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">
                <?= $rol === 'ADMIN' ? 'Aprobados y Reprobados por Grupo' : 'Promedio por Materia en Mi Grupo' ?>
            </div>
            <div class="card-body" style="min-height: 250px;">
                <canvas id="dashChartRight"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card card-inst">
    <div class="card-header bg-white py-3">
        <h3 class="h6 fw-bold mb-0">
            <i class="bi bi-grid-fill text-primary me-2"></i>Accesos rápidos
        </h3>
    </div>
    <div class="card-body">
        <?php if ($rol === 'ADMIN'): ?>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=alumnos/index" class="btn btn-outline-primary w-100 text-start p-3 h-100">
                        <i class="bi bi-people-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Alumnos</div>
                        <small class="text-muted">Registro y validación CURP</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=docentes/index" class="btn btn-outline-primary w-100 text-start p-3 h-100">
                        <i class="bi bi-person-badge-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Docentes</div>
                        <small class="text-muted">Altas y asignación titular</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=incidencias/index" class="btn btn-outline-warning w-100 text-start p-3 h-100">
                        <i class="bi bi-exclamation-triangle-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Incidencias</div>
                        <small class="text-muted">Acuerdos y seguimiento</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=reportes/estadisticas" class="btn btn-outline-danger w-100 text-start p-3 h-100">
                        <i class="bi bi-bar-chart-line-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Estadísticas</div>
                        <small class="text-muted">Aprobación y reprobación</small>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=alumnos/mi-grupo" class="btn btn-outline-primary w-100 text-start p-3 h-100">
                        <i class="bi bi-people-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Lista de Alumnos</div>
                        <small class="text-muted">Consultar grupo asignado</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=asistencias/pase-lista" class="btn btn-outline-success w-100 text-start p-3 h-100">
                        <i class="bi bi-check2-square fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Pase de Lista</div>
                        <small class="text-muted">Registro diario del grupo</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=evaluaciones/actividades" class="btn btn-outline-primary w-100 text-start p-3 h-100">
                        <i class="bi bi-journal-text fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Actividades</div>
                        <small class="text-muted">Tareas, actividades y exámenes</small>
                    </a>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <a href="<?= $baseUrl ?>/index.php?route=calificaciones/index" class="btn btn-outline-danger w-100 text-start p-3 h-100">
                        <i class="bi bi-grid-3x3-gap-fill fs-4 d-block mb-2"></i>
                        <div class="fw-semibold">Calificaciones</div>
                        <small class="text-muted">Sábana y promedios</small>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
