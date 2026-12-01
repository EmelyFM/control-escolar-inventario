<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Lista de Alumnos de Mi Grupo</h2>
        <small class="text-muted">
            <?php if (!empty($asignacion)): ?>
                Grupo titular: <strong><?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;</strong>
                &middot; Ciclo <?= Validator::escape($asignacion['ciclo_nombre']) ?>
            <?php else: ?>
                No cuentas con un grupo titular asignado en el ciclo escolar activo.
            <?php endif; ?>
        </small>
    </div>
    <?php if (!empty($asignacion)): ?>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success btn-sm" id="btnExportarAlumnosExcel">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Exportar Excel
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm" id="btnExportarAlumnosPdf">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Exportar PDF
            </button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($asignacion)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Solicita a la Dirección la asignación de tu grupo titular para consultar tu lista de alumnos.</div>
    </div>
<?php else: ?>
    <div class="card card-inst">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaMiGrupo" class="table table-hover align-middle w-100">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>CURP</th>
                            <th>Alumno</th>
                            <th>Fecha de Inscripción</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
