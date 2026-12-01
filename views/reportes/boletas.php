<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Boletas de Calificaciones PDF</h2>
        <small class="text-muted">
            <?php if ($isAdmin): ?>
                Generación de boletas individuales en PDF con calificaciones reales de MySQL (RF-08)
            <?php elseif (!empty($asignacion)): ?>
                Alumnos de tu grupo titular: <strong><?= Validator::escape($asignacion['grado_nombre']) ?> &ldquo;<?= Validator::escape($asignacion['grupo_nombre']) ?>&rdquo;</strong>
            <?php else: ?>
                No cuentas con un grupo titular asignado en el ciclo activo.
            <?php endif; ?>
        </small>
    </div>
</div>

<?php if (!$isAdmin && empty($asignacion)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Solicita a la Dirección la asignación de tu grupo titular para emitir boletas.</div>
    </div>
<?php else: ?>
    <?php if ($isAdmin): ?>
        <div class="card card-inst mb-3">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label for="filtroCicloBoleta" class="form-label small fw-semibold mb-1">Ciclo Escolar</label>
                        <select id="filtroCicloBoleta" class="form-select form-select-sm">
                            <option value="">Todos los ciclos</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="filtroGrupoBoleta" class="form-label small fw-semibold mb-1">Grupo</label>
                        <select id="filtroGrupoBoleta" class="form-select form-select-sm">
                            <option value="">Todos los grupos</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card card-inst" id="cardBoletas" data-is-admin="<?= $isAdmin ? '1' : '0' ?>">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaBoletas" class="table table-hover align-middle w-100">
                    <thead>
                        <tr>
                            <th>Ciclo</th>
                            <th>CURP</th>
                            <th>Alumno</th>
                            <th>Grado y Grupo</th>
                            <th>Promedio General</th>
                            <th>Resultado Final</th>
                            <th class="text-end">Boleta PDF</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
