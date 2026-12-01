<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$sessionUser = Auth::user();
$nombreUsuario = Validator::escape($sessionUser['nombre_completo'] ?? 'Usuario');
$rolUsuario = (string) ($sessionUser['rol'] ?? '');
$rolEtiqueta = $rolUsuario === 'ADMIN' ? 'Administrador (Director)' : 'Docente';
$rolBadgeClass = $rolUsuario === 'ADMIN' ? 'badge-role-admin' : 'badge-role-docente';
$cicloNombre = isset($cicloActivo['nombre']) ? Validator::escape($cicloActivo['nombre']) : 'Sin ciclo activo';
?>
<header class="app-navbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Menú">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <h1 id="navbarPageTitle" class="h5 mb-0 fw-semibold text-dark">
                <?= Validator::escape($pageTitle ?? 'Panel Principal') ?>
            </h1>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
        <span class="badge bg-light text-dark border px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-calendar2-week text-primary"></i>
            <span id="navbarCicloNombre">Ciclo: <?= $cicloNombre ?></span>
        </span>

        <div class="d-flex align-items-center gap-2">
            <div class="text-end d-none d-md-block lh-sm">
                <div class="fw-semibold small"><?= $nombreUsuario ?></div>
                <span class="badge <?= $rolBadgeClass ?> rounded-pill"><?= Validator::escape($rolEtiqueta) ?></span>
            </div>
            <button type="button" id="btnLogout" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-sm-inline">Cerrar sesión</span>
            </button>
        </div>
    </div>
</header>

<main id="appMainContent" class="app-content container-fluid">
