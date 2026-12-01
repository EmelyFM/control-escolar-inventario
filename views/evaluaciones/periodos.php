<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Períodos de Evaluación</h2>
        <small class="text-muted">Los docentes solo pueden capturar actividades y calificaciones dentro de períodos activos y vigentes (RN-09)</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevoPeriodo">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Período
    </button>
</div>

<div class="card card-inst mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="filtroCicloPeriodo" class="form-label small fw-semibold mb-1">Filtrar por Ciclo Escolar</label>
                <select id="filtroCicloPeriodo" class="form-select form-select-sm">
                    <option value="">Todos los ciclos</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaPeriodos" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Ciclo</th>
                        <th>#</th>
                        <th>Nombre del Período</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Actividades</th>
                        <th>Estado / Vigencia Hoy</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPeriodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formPeriodo" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalPeriodoTitle">Nuevo Período de Evaluación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="periodoId">
                <div class="mb-3" id="wrapPeriodoCiclo">
                    <label for="periodoCiclo" class="form-label fw-semibold">Ciclo Escolar</label>
                    <select class="form-select" id="periodoCiclo" required></select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label for="periodoNumero" class="form-label fw-semibold">Número</label>
                        <input type="text" inputmode="numeric" class="form-control" id="periodoNumero" data-validate="int" min="1" max="6" maxlength="1" placeholder="1-6" required>
                    </div>
                    <div class="col-md-8">
                        <label for="periodoNombre" class="form-label fw-semibold">Nombre</label>
                        <input type="text" class="form-control" id="periodoNombre" data-validate="text-letters" minlength="3" maxlength="60" placeholder="Ej. Trimestre 1" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="periodoInicio" class="form-label fw-semibold">Fecha Inicio</label>
                        <input type="date" class="form-control" id="periodoInicio" required>
                    </div>
                    <div class="col-md-6">
                        <label for="periodoFin" class="form-label fw-semibold">Fecha Fin</label>
                        <input type="date" class="form-control" id="periodoFin" required>
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="periodoActivo" checked>
                    <label class="form-check-label" for="periodoActivo">Período autorizado (abierto)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst">Guardar</button>
            </div>
        </form>
    </div>
</div>
