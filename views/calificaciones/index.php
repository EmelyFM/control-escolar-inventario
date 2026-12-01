<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0"><?= $isAdmin ? 'Consulta de Calificaciones' : 'Sábana de Calificaciones' ?></h2>
        <small class="text-muted">
            <?php if ($isAdmin): ?>
                Consulta de sábana por ciclo, grupo, materia y período de evaluación
            <?php elseif (!empty($asignacion)): ?>
                Grupo titular: <strong><?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;</strong>
                &middot; Cálculo automático de promedios (RN-09)
            <?php else: ?>
                Sin grupo titular asignado en el ciclo activo.
            <?php endif; ?>
        </small>
    </div>
    <?php if (!$isAdmin && !empty($asignacion)): ?>
        <button type="button" class="btn btn-inst d-none" id="btnGuardarSabana">
            <i class="bi bi-save2-fill me-1"></i> Guardar Calificaciones
        </button>
    <?php endif; ?>
</div>

<?php if (!$isAdmin && empty($asignacion)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Solicita a la Dirección la asignación de tu grupo titular para capturar calificaciones.</div>
    </div>
<?php else: ?>
    <div
        class="card card-inst mb-3"
        id="sabanaConfig"
        data-is-admin="<?= $isAdmin ? '1' : '0' ?>"
        data-id-grado="<?= !empty($asignacion) ? (int) $asignacion['id_grado'] : '' ?>"
        data-min-grade="<?= MIN_PASSING_GRADE ?>"
    >
        <div class="card-body py-3">
            <form id="formFiltroSabana" class="row g-2 align-items-end">
                <?php if ($isAdmin): ?>
                    <div class="col-md-3">
                        <label for="sabCiclo" class="form-label small fw-semibold mb-1">Ciclo Escolar</label>
                        <select id="sabCiclo" class="form-select form-select-sm" required></select>
                    </div>
                    <div class="col-md-3">
                        <label for="sabGrupo" class="form-label small fw-semibold mb-1">Grupo</label>
                        <select id="sabGrupo" class="form-select form-select-sm" required></select>
                    </div>
                <?php endif; ?>
                <div class="col-md-<?= $isAdmin ? '3' : '5' ?>">
                    <label for="sabMateria" class="form-label small fw-semibold mb-1">Materia</label>
                    <select id="sabMateria" class="form-select form-select-sm" required></select>
                </div>
                <div class="col-md-<?= $isAdmin ? '2' : '5' ?>">
                    <label for="sabPeriodo" class="form-label small fw-semibold mb-1">Período</label>
                    <select id="sabPeriodo" class="form-select form-select-sm" required></select>
                </div>
                <div class="col-md-<?= $isAdmin ? '1' : '2' ?>">
                    <button type="submit" class="btn btn-inst btn-sm w-100">
                        <i class="bi bi-search me-1"></i> Cargar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="sabanaAlert" class="alert alert-info d-none mb-3"></div>

    <div class="card card-inst d-none" id="cardSabanaTabla">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="tablaSabana">
                    <thead id="theadSabana"></thead>
                    <tbody id="tbodySabana"></tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
