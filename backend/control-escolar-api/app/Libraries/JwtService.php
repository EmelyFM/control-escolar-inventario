<?php

declare(strict_types=1);

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/**
 * Servicio de emisión y validación de Access Tokens (JWT) y Refresh Tokens.
 */
final class JwtService
{
    private const ALGO = 'HS256';

    private static function secret(): string
    {
        $secret = (string) env('JWT_SECRET', '');
        if ($secret === '') {
            throw new \RuntimeException('JWT_SECRET no configurado en el entorno.');
        }
        return $secret;
    }

    public static function accessTtl(): int
    {
        return max(60, (int) env('JWT_ACCESS_TTL', 900));
    }

    public static function refreshTtl(): int
    {
        return max(300, (int) env('JWT_REFRESH_TTL', 28800));
    }

    /**
     * Genera un Access Token JWT de corta duración (almacenado en memoria en Angular).
     */
    public static function issueAccessToken(array $userPayload): string
    {
        $now = time();
        $claims = [
            'iss'  => (string) env('app.baseURL', 'control-escolar-api'),
            'iat'  => $now,
            'exp'  => $now + self::accessTtl(),
            'type' => 'access',
            'sub'  => (int) $userPayload['id_usuario'],
            'user' => $userPayload,
        ];

        return JWT::encode($claims, self::secret(), self::ALGO);
    }

    /**
     * Genera un Refresh Token JWT (almacenado en cookie HttpOnly).
     */
    public static function issueRefreshToken(int $idUsuario): string
    {
        $now = time();
        $claims = [
            'iss'  => (string) env('app.baseURL', 'control-escolar-api'),
            'iat'  => $now,
            'exp'  => $now + self::refreshTtl(),
            'type' => 'refresh',
            'sub'  => $idUsuario,
            'jti'  => bin2hex(random_bytes(16)),
        ];

        return JWT::encode($claims, self::secret(), self::ALGO);
    }

    /**
     * Decodifica y valida un token verificando su tipo ('access' o 'refresh').
     */
    public static function decode(string $token, string $expectedType): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key(self::secret(), self::ALGO));
            $arr = json_decode(json_encode($decoded), true);
            if (!is_array($arr) || ($arr['type'] ?? '') !== $expectedType) {
                return null;
            }
            return $arr;
        } catch (Throwable $e) {
            return null;
        }
    }
}
