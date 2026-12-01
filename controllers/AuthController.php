<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador de autenticación: inicio de sesión, cierre de sesión y perfil actual.
 */
final class AuthController extends Controller
{
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
    }

    /**
     * Muestra la vista de inicio de sesión o redirige al dashboard si ya existe sesión.
     */
    public function loginView(): void
    {
        if (Auth::check()) {
            header('Location: ' . BASE_URL . '/index.php?route=dashboard/index');
            exit;
        }

        $this->render('auth/login', [
            'pageTitle' => 'Iniciar Sesión',
        ], false);
    }

    /**
     * Procesa la autenticación mediante Fetch API y devuelve respuesta JSON.
     */
    public function login(): void
    {
        $this->requireMethod('POST');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $username = Validator::cleanString($payload['username'] ?? '');
        $password = (string) ($payload['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->jsonError('Ingresa tu usuario y contraseña.', 422);
        }

        $user = $this->usuarioModel->findByUsername($username);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $this->jsonError('Usuario o contraseña incorrectos.', 401);
        }

        if ((int) $user['activo'] !== 1) {
            $this->jsonError('Esta cuenta de usuario se encuentra desactivada.', 403);
        }

        Auth::login($user);

        $this->jsonSuccess('Inicio de sesión exitoso.', [
            'redirect' => BASE_URL . '/index.php?route=dashboard/index',
            'user'     => Auth::user(),
        ]);
    }

    /**
     * Cierra la sesión activa de forma segura vía POST protegido con CSRF.
     */
    public function logout(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->verifyCsrf();

        Auth::logout();

        $this->jsonSuccess('Sesión cerrada correctamente.', [
            'redirect' => BASE_URL . '/index.php?route=auth/login',
        ]);
    }

    /**
     * Retorna la información del usuario autenticado en sesión.
     */
    public function me(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        $this->jsonSuccess('Sesión activa.', [
            'user' => Auth::user(),
        ]);
    }
}
