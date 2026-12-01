<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Grados Académicos</h2>
        <small class="text-muted">Administración de los grados escolares de la telesecundaria</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevoGrado">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Grado
    </button>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaGrados" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Nombre</th>
                        <th>Grupos Activos</th>
                        <th>Materias Activas</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGrado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formGrado" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalGradoTitle">Nuevo Grado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="gradoId" name="id_grado">
                <div class="mb-3">
                    <label for="numeroGrado" class="form-label fw-semibold">Número de Grado</label>
                    <input type="text" inputmode="numeric" class="form-control" id="numeroGrado" data-validate="int" min="1" max="12" maxlength="2" placeholder="Solo números (1-12)" required>
                </div>
                <div class="mb-3">
                    <label for="nombreGrado" class="form-label fw-semibold">Nombre del Grado</label>
                    <input type="text" class="form-control" id="nombreGrado" data-validate="text-letters" minlength="2" maxlength="50" placeholder="Ej. 1° Grado" required>
                </div>
                <div class="form-check form-switch" id="gradoActivoWrap">
                    <input class="form-check-input" type="checkbox" id="gradoActivo" checked>
                    <label class="form-check-label" for="gradoActivo">Grado activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst" id="btnGuardarGrado">Guardar</button>
            </div>
        </form>
    </div>
</div>
