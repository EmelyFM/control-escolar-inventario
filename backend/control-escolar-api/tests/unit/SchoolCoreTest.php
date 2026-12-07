<?php

declare(strict_types=1);

use App\Libraries\JwtService;
use App\Libraries\SchoolValidator;
use App\Models\CalificacionModel;
use PHPUnit\Framework\TestCase;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return $_ENV[$key] ?? (getenv($key) !== false ? getenv($key) : $default);
    }
}

final class SchoolCoreTest extends TestCase
{
    public function testValidCurp(): void
    {
        $this->assertTrue(SchoolValidator::isValidCurp('GALJ140315HDFRRL01'));
        $this->assertFalse(SchoolValidator::isValidCurp('INVALIDA123'));
        $this->assertFalse(SchoolValidator::isValidCurp('GALJ140315HDFRRL0'));
    }

    public function testValidDatesAndGrades(): void
    {
        $this->assertTrue(SchoolValidator::isValidDate('2026-11-25'));
        $this->assertFalse(SchoolValidator::isValidDate('2026-02-30'));
        $this->assertTrue(SchoolValidator::isDecimalInRange('9.50', 0.0, 10.0));
        $this->assertFalse(SchoolValidator::isDecimalInRange('10.5', 0.0, 10.0));
        $this->assertFalse(SchoolValidator::isDecimalInRange('-1', 0.0, 10.0));
    }

    public function testValidCicloAndMateria(): void
    {
        $this->assertTrue(SchoolValidator::isValidCicloNombre('2026-2027'));
        $this->assertFalse(SchoolValidator::isValidCicloNombre('2027-2026'));
        $this->assertTrue(SchoolValidator::isValidClave('ESP-101'));
        $this->assertTrue(SchoolValidator::isValidMateriaNombre('Matemáticas I'));
        $this->assertFalse(SchoolValidator::isValidMateriaNombre('12345'));
    }

    public function testCalcularPromedioPonderadoYSimple(): void
    {
        $resPonderado = CalificacionModel::calcularPromedio([
            ['calificacion' => 8.0, 'ponderacion' => 40],
            ['calificacion' => 9.0, 'ponderacion' => 60],
        ]);
        $this->assertSame(8.6, $resPonderado['promedio']);
        $this->assertSame('APROBADO', $resPonderado['estado']);

        $resReprobado = CalificacionModel::calcularPromedio([
            ['calificacion' => 5.0, 'ponderacion' => 0],
            ['calificacion' => 5.5, 'ponderacion' => 0],
        ]);
        $this->assertSame(5.25, $resReprobado['promedio']);
        $this->assertSame('REPROBADO', $resReprobado['estado']);

        $resVacio = CalificacionModel::calcularPromedio([]);
        $this->assertNull($resVacio['promedio']);
        $this->assertSame('PENDIENTE', $resVacio['estado']);
    }

    public function testJwtAccessAndRefreshIsolation(): void
    {
        $_ENV['JWT_SECRET'] = 'clave_de_prueba_segura_para_phpunit_32_chars';

        $access = JwtService::issueAccessToken(['id_usuario' => 1, 'rol' => 'ADMIN']);
        $refresh = JwtService::issueRefreshToken(1);

        $decodedAccess = JwtService::decode($access, 'access');
        $this->assertNotNull($decodedAccess);
        $this->assertSame('ADMIN', $decodedAccess['user']['rol']);

        $this->assertNull(JwtService::decode($refresh, 'access'));
        $this->assertNull(JwtService::decode($access, 'refresh'));
    }
}
