<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Estadísticas Escolares</h2>
        <small class="text-muted">Aprobación y reprobación calculada con calificaciones reales de MySQL (RF-01)</small>
    </div>
</div>

<div class="card card-inst mb-3" id="cardStatsRoot">
    <div class="card-body py-3">
        <form id="formFiltrosStats" class="row g-2 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label for="statsCiclo" class="form-label small fw-semibold mb-1">Ciclo Escolar</label>
                <select id="statsCiclo" class="form-select form-select-sm"></select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="statsGrado" class="form-label small fw-semibold mb-1">Grado</label>
                <select id="statsGrado" class="form-select form-select-sm">
                    <option value="">Todos los grados</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="statsGrupo" class="form-label small fw-semibold mb-1">Grupo</label>
                <select id="statsGrupo" class="form-select form-select-sm">
                    <option value="">Todos los grupos</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="statsPeriodo" class="form-label small fw-semibold mb-1">Período</label>
                <select id="statsPeriodo" class="form-select form-select-sm">
                    <option value="">Todos los períodos</option>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Alumnos Evaluados</div>
                <div class="h3 fw-bold mb-0 mt-1" id="statEvaluados">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-success h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Aprobados</div>
                <div class="h3 fw-bold text-success mb-0 mt-1" id="statAprobados">0</div>
                <small class="text-muted" id="statPctAprob">0%</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-accent h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Reprobados</div>
                <div class="h3 fw-bold text-danger mb-0 mt-1" id="statReprobados">0</div>
                <small class="text-muted" id="statPctReprob">0%</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Promedio General</div>
                <div class="h3 fw-bold text-primary mb-0 mt-1" id="statPromGeneral">-</div>
            </div>
        </div>
    </div>
</div>

<div id="statsEmptyMsg" class="alert alert-info d-none mb-3">
    <i class="bi bi-info-circle me-1"></i> Sin calificaciones registradas para los filtros seleccionados.
</div>

<!-- Gráficas Chart.js -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">Distribución Aprobación Global</div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 260px;">
                <canvas id="chartGlobalStats"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">Aprobados y Reprobados por Grupo</div>
            <div class="card-body" style="min-height: 260px;">
                <canvas id="chartGruposStats"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">Promedio por Materia</div>
            <div class="card-body" style="min-height: 260px;">
                <canvas id="chartMateriasStats"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-inst h-100">
            <div class="card-header bg-white fw-semibold">Detalle por Materia</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="tablaDetalleMaterias">
                        <thead>
                            <tr>
                                <th>Materia</th>
                                <th class="text-center">Aprobados</th>
                                <th class="text-center">Reprobados</th>
                                <th class="text-end">Promedio</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyStatsMaterias"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
