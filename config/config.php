<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

date_default_timezone_set('America/Mexico_City');

define('ROOT_PATH', dirname(__DIR__));
define('APP_NAME', 'Sistema de Control Escolar — Telesecundaria');
define('APP_SHORT_NAME', 'Control Escolar');
define('APP_ENV', 'development');
define('MIN_PASSING_GRADE', 6.0);

// Cálculo seguro de BASE_URL sin barra final
$detectedBaseUrl = '/PROG_WEB_AVANZADO/sistem';
if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_NAME'])) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $detectedBaseUrl = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
}
define('BASE_URL', $detectedBaseUrl);

// Configuración de Base de Datos (XAMPP / MySQL)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'sistema_esc');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de Sesiones Seguras
define('SESSION_NAME', 'TELESEC_SESSID');
define('SESSION_LIFETIME', 7200); // 2 horas
