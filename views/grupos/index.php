<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Grupos Escolares</h2>
        <small class="text-muted">Administración de grupos por grado académico</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevoGrupo">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Grupo
    </button>
</div>

<div class="card card-inst mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="filtroGradoGrupo" class="form-label small fw-semibold mb-1">Filtrar por Grado</label>
                <select id="filtroGradoGrupo" class="form-select form-select-sm">
                    <option value="">Todos los grados</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaGrupos" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Grado</th>
                        <th>Grupo</th>
                        <th>Alumnos Inscritos (Ciclo Activo)</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGrupo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formGrupo" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalGrupoTitle">Nuevo Grupo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="grupoId">
                <div class="mb-3">
                    <label for="grupoGrado" class="form-label fw-semibold">Grado Académico</label>
                    <select class="form-select" id="grupoGrado" required>
                        <option value="">Selecciona un grado...</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="grupoNombre" class="form-label fw-semibold">Letra / Nombre del Grupo</label>
                    <input type="text" class="form-control text-uppercase" id="grupoNombre" data-validate="letters-no-space" minlength="1" maxlength="10" placeholder="Solo letras (Ej. A, B, C)" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="grupoActivo" checked>
                    <label class="form-check-label" for="grupoActivo">Grupo activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst">Guardar</button>
            </div>
        </form>
    </div>
</div>
