<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Catálogo de Materias</h2>
        <small class="text-muted">Cada materia está asociada al grado académico correspondiente (RN-05)</small>
    </div>
    <button type="button" class="btn btn-inst" id="btnNuevaMateria">
        <i class="bi bi-plus-circle me-1"></i> Nueva Materia
    </button>
</div>

<div class="card card-inst mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="filtroGradoMateria" class="form-label small fw-semibold mb-1">Filtrar por Grado</label>
                <select id="filtroGradoMateria" class="form-select form-select-sm">
                    <option value="">Todos los grados</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card card-inst">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaMaterias" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Clave</th>
                        <th>Materia</th>
                        <th>Grado Asociado</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMateria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formMateria" class="modal-content" data-validate-form novalidate>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-semibold" id="modalMateriaTitle">Nueva Materia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="materiaId">
                <div class="mb-3">
                    <label for="materiaGrado" class="form-label fw-semibold">Grado Académico</label>
                    <select class="form-select" id="materiaGrado" required>
                        <option value="">Selecciona un grado...</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="materiaClave" class="form-label fw-semibold">Clave</label>
                    <input type="text" class="form-control text-uppercase" id="materiaClave" data-validate="clave" minlength="3" maxlength="20" placeholder="Ej. ESP-101" required>
                </div>
                <div class="mb-3">
                    <label for="materiaNombre" class="form-label fw-semibold">Nombre de la Materia</label>
                    <input type="text" class="form-control" id="materiaNombre" data-validate="materia" minlength="2" maxlength="120" placeholder="Solo letras (Ej. Español I)" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="materiaActivo" checked>
                    <label class="form-check-label" for="materiaActivo">Materia activa</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-inst">Guardar</button>
            </div>
        </form>
    </div>
</div>
