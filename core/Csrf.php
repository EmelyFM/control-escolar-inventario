<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Protección contra ataques CSRF mediante tokens criptográficos por sesión.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Obtiene el token CSRF vigente o genera uno nuevo si no existe.
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Regenera el token CSRF (recomendado tras iniciar sesión).
     */
    public static function regenerate(): string
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Extrae el token enviado en la petición (cabecera HTTP, POST o JSON).
     */
    public static function getRequestToken(?array $jsonBody = null): ?string
    {
        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return trim($_SERVER['HTTP_X_CSRF_TOKEN']);
        }

        if (!empty($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            return trim($_POST['csrf_token']);
        }

        if ($jsonBody !== null && !empty($jsonBody['csrf_token']) && is_string($jsonBody['csrf_token'])) {
            return trim($jsonBody['csrf_token']);
        }

        return null;
    }

    /**
     * Verifica la validez del token CSRF mediante comparación en tiempo constante.
     */
    public static function verify(?string $token = null, ?array $jsonBody = null): bool
    {
        $sessionToken = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        $providedToken = $token ?? self::getRequestToken($jsonBody);
        if (!is_string($providedToken) || $providedToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $providedToken);
    }

    /**
     * Genera un campo input oculto listo para formularios HTML.
     */
    public static function field(): string
    {
        $escaped = htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $escaped . '">';
    }
}
