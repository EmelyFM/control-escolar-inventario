<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Utilidad para estandarizar respuestas JSON y detección de peticiones AJAX/API.
 */
final class Response
{
    /**
     * Determina si la petición espera respuesta JSON (Fetch API / AJAX / ruta api/*).
     */
    public static function isAjaxRequest(): bool
    {
        $route = (string) ($_GET['route'] ?? '');
        if (str_starts_with($route, 'api/')) {
            return true;
        }

        $xRequestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xRequestedWith === 'xmlhttprequest') {
            return true;
        }

        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        return str_contains($contentType, 'application/json');
    }

    /**
     * Envía una respuesta JSON con estructura uniforme y finaliza la ejecución.
     */
    public static function json(bool $success, string $message, mixed $data = null, int $statusCode = 200): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data ?? new stdClass(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;
    }

    public static function ok(string $message, mixed $data = null): never
    {
        self::json(true, $message, $data, 200);
    }

    public static function created(string $message, mixed $data = null): never
    {
        self::json(true, $message, $data, 201);
    }

    public static function error(string $message, int $statusCode = 400, mixed $data = null): never
    {
        self::json(false, $message, $data, $statusCode);
    }
}
