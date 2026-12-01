<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Ciclos Escolares</h2>
        <small class="text-muted">Solo un ciclo escolar puede permanecer activo a la vez</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevoCiclo">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Ciclo Escolar
    </button>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaCiclos" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Ciclo Escolar</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Inscripciones</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCiclo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formCiclo" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalCicloTitle">Nuevo Ciclo Escolar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cicloId">
                <div class="mb-3">
                    <label for="cicloNombre" class="form-label fw-semibold">Nombre del Ciclo</label>
                    <input type="text" class="form-control" id="cicloNombre" data-validate="ciclo" minlength="9" maxlength="9" placeholder="Ej. 2027-2028" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="cicloInicio" class="form-label fw-semibold">Fecha de Inicio</label>
                        <input type="date" class="form-control" id="cicloInicio" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cicloFin" class="form-label fw-semibold">Fecha de Fin</label>
                        <input type="date" class="form-control" id="cicloFin" required>
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="cicloActivo">
                    <label class="form-check-label" for="cicloActivo">Establecer como ciclo escolar activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst">Guardar</button>
            </div>
        </form>
    </div>
</div>
