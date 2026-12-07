<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use stdClass;

/**
 * Filtro de autorización por rol (RN-06). Uso en rutas: 'role:ADMIN' o 'role:ADMIN,DOCENTE'.
 */
final class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        $user = $request->authUser ?? null;
        if (!is_array($user) || empty($user['rol'])) {
            return Services::response()
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Sesión no autenticada.',
                    'data'    => new stdClass(),
                ]);
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles !== [] && !in_array((string) $user['rol'], $allowedRoles, true)) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No cuentas con permisos suficientes para realizar esta acción.',
                    'data'    => new stdClass(),
                ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
