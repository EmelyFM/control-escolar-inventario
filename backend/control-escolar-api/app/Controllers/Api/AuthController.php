<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\JwtService;
use App\Libraries\SchoolValidator;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de autenticación JWT + Refresh Cookie HttpOnly para arquitectura cross-domain.
 */
final class AuthController extends BaseApiController
{
    private const REFRESH_COOKIE = 'TELESEC_REFRESH';
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
    }

    public function login(): ResponseInterface
    {
        $payload = $this->getPayload();
        $username = SchoolValidator::cleanString($payload['username'] ?? '');
        $password = (string) ($payload['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->jsonError('Ingresa tu usuario y contraseña.', 422);
        }

        $user = $this->usuarioModel->findByUsername($username);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return $this->jsonError('Usuario o contraseña incorrectos.', 401);
        }

        if ((int) $user['activo'] !== 1) {
            return $this->jsonError('Esta cuenta de usuario se encuentra desactivada.', 403);
        }

        $userPayload = $this->buildUserPayload($user);
        $accessToken = JwtService::issueAccessToken($userPayload);
        $refreshToken = JwtService::issueRefreshToken((int) $user['id_usuario']);

        $this->setRefreshCookie($refreshToken);

        return $this->jsonSuccess('Inicio de sesión exitoso.', [
            'access_token' => $accessToken,
            'expires_in'   => JwtService::accessTtl(),
            'user'         => $userPayload,
        ]);
    }

    public function refresh(): ResponseInterface
    {
        $refreshToken = (string) ($this->request->getCookie(self::REFRESH_COOKIE) ?? '');
        if ($refreshToken === '') {
            return $this->jsonError('No existe sesión de actualización activa.', 401);
        }

        $claims = JwtService::decode($refreshToken, 'refresh');
        if (!$claims || empty($claims['sub'])) {
            $this->clearRefreshCookie();
            return $this->jsonError('Sesión expirada. Inicia sesión nuevamente.', 401);
        }

        $userBase = $this->usuarioModel->findById((int) $claims['sub']);
        if (!$userBase || (int) $userBase['activo'] !== 1) {
            $this->clearRefreshCookie();
            return $this->jsonError('Usuario inactivo o inexistente.', 401);
        }

        $fullUser = $this->usuarioModel->findByUsername((string) $userBase['username']);
        if (!$fullUser) {
            $this->clearRefreshCookie();
            return $this->jsonError('Usuario no encontrado.', 401);
        }

        $userPayload = $this->buildUserPayload($fullUser);
        $newAccessToken = JwtService::issueAccessToken($userPayload);
        $newRefreshToken = JwtService::issueRefreshToken((int) $fullUser['id_usuario']);

        $this->setRefreshCookie($newRefreshToken);

        return $this->jsonSuccess('Sesión renovada correctamente.', [
            'access_token' => $newAccessToken,
            'expires_in'   => JwtService::accessTtl(),
            'user'         => $userPayload,
        ]);
    }

    public function logout(): ResponseInterface
    {
        $this->clearRefreshCookie();
        return $this->jsonSuccess('Sesión cerrada correctamente.');
    }

    public function me(): ResponseInterface
    {
        return $this->jsonSuccess('Sesión activa.', [
            'user' => $this->currentUser(),
        ]);
    }

    private function buildUserPayload(array $user): array
    {
        return [
            'id_usuario'      => (int) $user['id_usuario'],
            'username'        => (string) $user['username'],
            'rol'             => (string) $user['rol'],
            'nombre_completo' => (string) $user['nombre_completo'],
            'id_docente'      => isset($user['id_docente']) && $user['id_docente'] !== null ? (int) $user['id_docente'] : null,
            'docente_nombre'  => $user['docente_nombre'] ?? null,
            'asignacion'      => $user['asignacion'] ?? null,
        ];
    }

    private function setRefreshCookie(string $token): void
    {
        $secure = filter_var(env('COOKIE_SECURE', false), FILTER_VALIDATE_BOOLEAN);
        $sameSite = (string) env('COOKIE_SAMESITE', 'Lax');

        $this->response->setCookie([
            'name'     => self::REFRESH_COOKIE,
            'value'    => $token,
            'expire'   => JwtService::refreshTtl(),
            'path'     => '/api/v1/auth',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    }

    private function clearRefreshCookie(): void
    {
        $secure = filter_var(env('COOKIE_SECURE', false), FILTER_VALIDATE_BOOLEAN);
        $sameSite = (string) env('COOKIE_SAMESITE', 'Lax');

        $this->response->setCookie([
            'name'     => self::REFRESH_COOKIE,
            'value'    => '',
            'expire'   => -3600,
            'path'     => '/api/v1/auth',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    }
}
