<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Actividades Académicas</h2>
        <small class="text-muted">
            <?php if (!empty($asignacion)): ?>
                Grupo titular: <strong><?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;</strong>
                &middot; Solo captura en períodos autorizados (RN-09)
            <?php else: ?>
                No cuentas con grupo titular asignado en el ciclo escolar activo.
            <?php endif; ?>
        </small>
    </div>
    <?php if (!empty($asignacion)): ?>
        <button type="button" class="btn btn-inst" id="btnNuevaActividad">
            <i class="bi bi-plus-circle me-1"></i> Nueva Actividad
        </button>
    <?php endif; ?>
</div>

<?php if (empty($asignacion)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Solicita a la Dirección la asignación de tu grupo titular para registrar actividades, tareas y exámenes.</div>
    </div>
<?php else: ?>
    <div id="boxEstadoPeriodoAct" class="alert alert-info py-2 small mb-3 d-none"></div>

    <div class="card card-inst mb-3" id="cardFiltrosAct" data-id-grado="<?= (int) $asignacion['id_grado'] ?>">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="filtroMateriaAct" class="form-label small fw-semibold mb-1">Materia (<?= Validator::escape($asignacion['grado_nombre']) ?>)</label>
                    <select id="filtroMateriaAct" class="form-select form-select-sm">
                        <option value="">Todas las materias de mi grado</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="filtroPeriodoAct" class="form-label small fw-semibold mb-1">Período de Evaluación</label>
                    <select id="filtroPeriodoAct" class="form-select form-select-sm">
                        <option value="">Todos los períodos</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-inst">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaActividades" class="table table-hover align-middle w-100">
                    <thead>
                        <tr>
                            <th>Período</th>
                            <th>Materia</th>
                            <th>Tipo</th>
                            <th>Título</th>
                            <th>Ponderación</th>
                            <th>Entrega</th>
                            <th>Calificadas</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalActividad" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="formActividad" class="modal-content" data-validate-form novalidate>
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-semibold" id="modalActividadTitle">Nueva Actividad Académica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="actividadId">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="actPeriodo" class="form-label fw-semibold">Período Autorizado</label>
                            <select class="form-select" id="actPeriodo" required></select>
                        </div>
                        <div class="col-md-6">
                            <label for="actMateria" class="form-label fw-semibold">Materia</label>
                            <select class="form-select" id="actMateria" required></select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label for="actTipo" class="form-label fw-semibold">Tipo</label>
                            <select class="form-select" id="actTipo" required>
                                <option value="ACTIVIDAD">ACTIVIDAD</option>
                                <option value="TAREA">TAREA</option>
                                <option value="EXAMEN">EXAMEN</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="actPonderacion" class="form-label fw-semibold">Ponderación (%)</label>
                            <input type="text" inputmode="decimal" min="0" max="100" class="form-control" id="actPonderacion" data-validate="decimal" value="20" required>
                        </div>
                        <div class="col-md-4">
                            <label for="actFecha" class="form-label fw-semibold">Fecha Entrega</label>
                            <input type="date" class="form-control" id="actFecha" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="actTitulo" class="form-label fw-semibold">Título</label>
                        <input type="text" class="form-control" id="actTitulo" data-validate="text-letters" minlength="3" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label for="actDescripcion" class="form-label fw-semibold">Descripción (opcional)</label>
                        <textarea class="form-control" id="actDescripcion" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-inst">Guardar Actividad</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
