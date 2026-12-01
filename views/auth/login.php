<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$baseUrl = Validator::escape(BASE_URL);
$csrfToken = Validator::escape(Csrf::token());
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <meta name="base-url" content="<?= $baseUrl ?>">
    <title>Iniciar Sesión | <?= Validator::escape(APP_SHORT_NAME) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $baseUrl ?>/public/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="card login-card">
        <div class="login-card-header">
            <div class="mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-10" style="width: 60px; height: 60px;">
                    <i class="bi bi-mortarboard-fill fs-2"></i>
                </span>
            </div>
            <h1 class="h4 fw-bold mb-1">Control Escolar</h1>
            <p class="small text-white-50 mb-0">Telesecundaria &middot; Acceso al Sistema</p>
        </div>

        <div class="card-body p-4">
            <form id="loginForm" novalidate>
                <?= Csrf::field() ?>

                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Usuario</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person-fill text-secondary"></i></span>
                        <input
                            type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            placeholder="Ej. director o docente1"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-secondary"></i></span>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required
                        >
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Mostrar u ocultar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="btnLogin" class="btn btn-inst w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al Sistema
                </button>
            </form>
        </div>

        <div class="card-footer bg-light text-center py-3 small text-muted">
            Acceso exclusivo para Director y Docentes autorizados
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php $loginApiVer = (string) (@filemtime(ROOT_PATH . '/public/js/api.js') ?: time()); ?>
    <script src="<?= $baseUrl ?>/public/js/api.js?v=<?= $loginApiVer ?>"></script>
    <script>
        (function () {
            const form = document.getElementById('loginForm');
            const btnLogin = document.getElementById('btnLogin');
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');

            toggleBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                toggleBtn.innerHTML = isPassword ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const username = document.getElementById('username').value.trim();
                const password = passwordInput.value;

                if (!username || !password) {
                    Notify.warning('Por favor completa usuario y contraseña.');
                    return;
                }

                const originalHtml = btnLogin.innerHTML;
                btnLogin.disabled = true;
                btnLogin.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verificando...';

                try {
                    const res = await Api.post('api/auth/login', { username, password });
                    await Notify.success(res.message, 'Bienvenido');
                    window.location.href = res.data.redirect;
                } catch (err) {
                    Notify.error(err.message, 'Acceso denegado');
                } finally {
                    btnLogin.disabled = false;
                    btnLogin.innerHTML = originalHtml;
                }
            });
        })();
    </script>
</body>
</html>
