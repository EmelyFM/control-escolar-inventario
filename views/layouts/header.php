<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$title = isset($pageTitle) ? Validator::escape($pageTitle) . ' | ' . APP_SHORT_NAME : APP_NAME;
$csrfToken = Validator::escape(Csrf::token());
$baseUrl = Validator::escape(BASE_URL);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <meta name="base-url" content="<?= $baseUrl ?>">
    <title><?= $title ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <?php $cssVer = (string) (@filemtime(ROOT_PATH . '/public/css/app.css') ?: time()); ?>
    <link href="<?= $baseUrl ?>/public/css/app.css?v=<?= $cssVer ?>" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
