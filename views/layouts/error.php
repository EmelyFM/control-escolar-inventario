<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$baseUrl = Validator::escape(BASE_URL);
$code = (int) ($errorCode ?? 404);
$title = Validator::escape($errorTitle ?? 'Error');
$message = Validator::escape($errorMessage ?? 'Ocurrió un error al procesar la solicitud.');
$homeUrl = Auth::check()
    ? $baseUrl . '/index.php?route=dashboard/index'
    : $baseUrl . '/index.php?route=auth/login';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $code ?> - <?= $title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $baseUrl ?>/public/css/app.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card card-inst text-center p-4" style="max-width: 480px; width: 100%;">
        <div class="card-body">
            <div class="display-4 fw-bold text-danger mb-2"><?= $code ?></div>
            <h1 class="h4 fw-semibold mb-2"><?= $title ?></h1>
            <p class="text-muted mb-4"><?= $message ?></p>
            <a href="<?= Validator::escape($homeUrl) ?>" class="btn btn-inst">
                <i class="bi bi-arrow-left me-1"></i> Volver al inicio
            </a>
        </div>
    </div>
</body>
</html>
