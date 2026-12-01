<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Inscripciones Escolares</h2>
        <small class="text-muted">Un alumno solo puede estar inscrito en un grado, grupo y ciclo escolar a la vez (RN-04)</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevaInscripcion">
        <i class="bi bi-card-checklist me-1"></i> Nueva Inscripción
    </button>
</div>

<div class="card card-inst mb-3">
    <div class="card-body py-3">
        <div class="row g-2">
            <div class="col-md-4">
                <label for="filtroCicloInsc" class="form-label small fw-semibold mb-1">Ciclo Escolar</label>
                <select id="filtroCicloInsc" class="form-select form-select-sm">
                    <option value="">Todos los ciclos</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filtroGradoInsc" class="form-label small fw-semibold mb-1">Grado</label>
                <select id="filtroGradoInsc" class="form-select form-select-sm">
                    <option value="">Todos los grados</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filtroGrupoInsc" class="form-label small fw-semibold mb-1">Grupo</label>
                <select id="filtroGrupoInsc" class="form-select form-select-sm">
                    <option value="">Todos los grupos</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaInscripciones" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Ciclo</th>
                        <th>CURP</th>
                        <th>Alumno</th>
                        <th>Grado y Grupo</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Nueva Inscripción -->
<div class="modal fade" id="modalInscripcion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formInscripcion" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalInscripcionTitle">Nueva Inscripción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="inscripcionId">

                <div class="mb-3" id="wrapAlumnoCiclo">
                    <div class="mb-3">
                        <label for="inscCiclo" class="form-label fw-semibold">Ciclo Escolar</label>
                        <select class="form-select" id="inscCiclo" required></select>
                    </div>
                    <div class="mb-3">
                        <label for="inscAlumno" class="form-label fw-semibold">Alumno</label>
                        <select class="form-select" id="inscAlumno" required></select>
                    </div>
                </div>

                <div class="mb-3 d-none" id="wrapAlumnoReadonly">
                    <label class="form-label fw-semibold">Alumno / Ciclo</label>
                    <input type="text" class="form-control bg-light" id="inscAlumnoInfo" readonly>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="inscGrado" class="form-label fw-semibold">Grado</label>
                        <select class="form-select" id="inscGrado" required></select>
                    </div>
                    <div class="col-md-6">
                        <label for="inscGrupo" class="form-label fw-semibold">Grupo</label>
                        <select class="form-select" id="inscGrupo" required></select>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label for="inscFecha" class="form-label fw-semibold">Fecha de Inscripción</label>
                        <input type="date" class="form-control" id="inscFecha" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="inscEstado" class="form-label fw-semibold">Estado</label>
                        <select class="form-select" id="inscEstado" required>
                            <option value="ACTIVA">ACTIVA</option>
                            <option value="BAJA">BAJA</option>
                            <option value="TRASLADO">TRASLADO</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst">Guardar</button>
            </div>
        </form>
    </div>
</div>
