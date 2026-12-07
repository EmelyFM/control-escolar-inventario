<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\JwtService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use stdClass;

/**
 * Filtro de autenticación JWT (Authorization: Bearer <token>).
 */
final class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+(\S+)$/i', $authHeader, $matches)) {
            return $this->unauthorized('Sesión expirada o no autenticada. Inicia sesión nuevamente.');
        }

        $payload = JwtService::decode($matches[1], 'access');
        if (!$payload || empty($payload['user']['id_usuario']) || empty($payload['user']['rol'])) {
            return $this->unauthorized('Token inválido o expirado.');
        }

        $request->authUser = $payload['user'];
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function unauthorized(string $message): ResponseInterface
    {
        return Services::response()
            ->setStatusCode(401)
            ->setJSON([
                'success' => false,
                'message' => $message,
                'data'    => new stdClass(),
            ]);
    }
}
