<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\CicloEscolarModel;
use CodeIgniter\HTTP\ResponseInterface;
use stdClass;

/**
 * Controlador base para toda la API REST con formato JSON uniforme y utilidades de sesión JWT.
 */
abstract class BaseApiController extends BaseController
{
    /**
     * Devuelve el payload JSON decodificado (o POST) como arreglo asociativo.
     */
    protected function getPayload(): array
    {
        $post = $this->request->getPost();
        if (is_array($post) && $post !== []) {
            return $post;
        }

        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        if (str_contains($contentType, 'application/json') || trim((string) $this->request->getBody()) !== '') {
            try {
                $json = $this->request->getJSON(true);
                if (is_array($json)) {
                    return $json;
                }
            } catch (\Throwable) {
                // Ignorar cuerpo no-JSON (ej. multipart/form-data) y devolver arreglo vacío
            }
        }

        return [];
    }

    protected function jsonResponse(bool $success, string $message, mixed $data = null, int $statusCode = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON([
                'success' => $success,
                'message' => $message,
                'data'    => $data ?? new stdClass(),
            ]);
    }

    protected function jsonSuccess(string $message, mixed $data = null, int $statusCode = 200): ResponseInterface
    {
        return $this->jsonResponse(true, $message, $data, $statusCode);
    }

    protected function jsonCreated(string $message, mixed $data = null): ResponseInterface
    {
        return $this->jsonResponse(true, $message, $data, 201);
    }

    protected function jsonError(string $message, int $statusCode = 400, mixed $data = null): ResponseInterface
    {
        return $this->jsonResponse(false, $message, $data, $statusCode);
    }

    /**
     * Obtiene el usuario autenticado inyectado por JwtAuthFilter en la petición actual.
     */
    protected function currentUser(): ?array
    {
        $user = $this->request->authUser ?? null;
        return is_array($user) ? $user : null;
    }

    protected function isAdmin(): bool
    {
        return ($this->currentUser()['rol'] ?? null) === 'ADMIN';
    }

    protected function isDocente(): bool
    {
        return ($this->currentUser()['rol'] ?? null) === 'DOCENTE';
    }

    protected function currentIdUsuario(): ?int
    {
        $id = $this->currentUser()['id_usuario'] ?? null;
        return $id !== null ? (int) $id : null;
    }

    protected function currentIdDocente(): ?int
    {
        $id = $this->currentUser()['id_docente'] ?? null;
        return $id !== null ? (int) $id : null;
    }

    protected function requireCicloActivoId(): ?int
    {
        $ciclo = (new CicloEscolarModel())->getActivo();
        return $ciclo ? (int) $ciclo['id_ciclo'] : null;
    }
}
