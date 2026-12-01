<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Gestión segura de sesiones PHP, autenticación y control de acceso basado en roles.
 */
final class Auth
{
    /**
     * Inicia la sesión PHP con parámetros endurecidos y control de expiración por inactividad.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) === '443');

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_name(SESSION_NAME);

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => $isHttps,
            ]);

            session_start();
        }

        if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_LIFETIME) {
            self::logout();
            return;
        }

        if (self::check()) {
            $_SESSION['last_activity'] = time();
        }
    }

    /**
     * Registra al usuario autenticado en sesión y regenera identificadores de seguridad.
     */
    public static function login(array $user): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        Csrf::regenerate();

        $_SESSION['user'] = [
            'id_usuario'      => (int) $user['id_usuario'],
            'username'        => (string) $user['username'],
            'rol'             => (string) $user['rol'],
            'nombre_completo' => (string) $user['nombre_completo'],
            'id_docente'      => isset($user['id_docente']) && $user['id_docente'] !== null ? (int) $user['id_docente'] : null,
            'docente_nombre'  => $user['docente_nombre'] ?? null,
            'asignacion'      => $user['asignacion'] ?? null,
        ];

        $_SESSION['last_activity'] = time();
    }

    /**
     * Cierra la sesión limpiando variables, cookie y almacenamiento del servidor.
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?? '/',
                    'domain'   => $params['domain'] ?? '',
                    'secure'   => (bool) ($params['secure'] ?? false),
                    'httponly' => (bool) ($params['httponly'] ?? true),
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user']['id_usuario']) && !empty($_SESSION['user']['rol']);
    }

    public static function user(): ?array
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION['user']['rol'] : null;
    }

    public static function idUsuario(): ?int
    {
        return self::check() ? (int) $_SESSION['user']['id_usuario'] : null;
    }

    public static function idDocente(): ?int
    {
        if (!self::check()) {
            return null;
        }
        return $_SESSION['user']['id_docente'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'ADMIN';
    }

    public static function isDocente(): bool
    {
        return self::role() === 'DOCENTE';
    }

    /**
     * Exige sesión activa; responde 401 JSON o redirige al login según el tipo de petición.
     */
    public static function requireAuth(): void
    {
        if (self::check()) {
            return;
        }

        if (Response::isAjaxRequest()) {
            Response::error('Sesión expirada o no autenticada. Inicia sesión nuevamente.', 401, [
                'redirect' => BASE_URL . '/index.php?route=auth/login',
            ]);
        }

        if (!headers_sent()) {
            header('Location: ' . BASE_URL . '/index.php?route=auth/login');
        }
        exit;
    }

    /**
     * Verifica que el usuario autenticado posea alguno de los roles permitidos (RN-06).
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();

        $allowed = is_array($roles) ? $roles : [$roles];
        $currentRole = self::role();

        if ($currentRole !== null && in_array($currentRole, $allowed, true)) {
            return;
        }

        if (Response::isAjaxRequest()) {
            Response::error('No cuentas con permisos suficientes para realizar esta acción.', 403);
        }

        http_response_code(403);
        $errorCode = 403;
        $errorTitle = 'Acceso Denegado';
        $errorMessage = 'Tu rol actual no tiene autorización para acceder a este módulo.';
        $errorView = ROOT_PATH . '/views/layouts/error.php';

        if (is_file($errorView)) {
            require $errorView;
        } else {
            echo '<h1>403 - Acceso Denegado</h1>';
        }
        exit;
    }
}
