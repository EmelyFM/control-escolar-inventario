<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Pase de Lista Diario</h2>
        <small class="text-muted">
            <?php if (!empty($asignacion)): ?>
                Grupo titular: <strong><?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;</strong>
                &middot; Fecha del servidor: <strong><?= date('d/m/Y', strtotime($fechaServidor)) ?></strong>
            <?php else: ?>
                No cuentas con un grupo titular asignado en el ciclo activo.
            <?php endif; ?>
        </small>
    </div>
    <?php if (!empty($asignacion)): ?>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-success btn-sm" id="btnTodosAsistencia" disabled>
                <i class="bi bi-check-all me-1"></i> Marcar todos Asistencia
            </button>
            <button type="button" class="btn btn-inst" id="btnGuardarPaseLista" disabled>
                <i class="bi bi-save2-fill me-1"></i> Guardar Pase de Lista
            </button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($asignacion)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Solicita a la Dirección la asignación de tu grupo titular para poder registrar asistencias.</div>
    </div>
<?php else: ?>
    <div id="alertaEstadoPase" class="alert alert-info d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-hourglass-split fs-5"></i>
        <span>Cargando lista de alumnos del día...</span>
    </div>

    <div class="card card-inst">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaPaseLista" class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>CURP</th>
                            <th>Alumno</th>
                            <th class="text-center">Asistencia</th>
                            <th class="text-center">Falta</th>
                            <th class="text-center">Retardo</th>
                            <th>Estado Registrado</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyPaseLista"></tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
