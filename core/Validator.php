<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Validaciones del lado del servidor y sanitización contra XSS.
 */
final class Validator
{
    /**
     * Escapa cadenas para salida segura en HTML (prevención XSS).
     */
    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Limpia espacios al inicio, al final y colapsa espacios múltiples internos.
     */
    public static function cleanString(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));
        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }

    /**
     * Valida CURP mexicana oficial de 18 caracteres (RN-01).
     */
    public static function isValidCurp(string $curp): bool
    {
        $normalized = strtoupper(trim($curp));
        if (strlen($normalized) !== 18) {
            return false;
        }

        $pattern = '/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[0-9A-Z]\d$/';
        return preg_match($pattern, $normalized) === 1;
    }

    /**
     * Valida formato estricto de fecha calendario.
     */
    public static function isValidDate(string $date, string $format = 'Y-m-d'): bool
    {
        $dt = DateTimeImmutable::createFromFormat($format, trim($date));
        return $dt !== false && $dt->format($format) === trim($date);
    }

    /**
     * Valida calificación numérica dentro del rango oficial 0.00 a 10.00.
     */
    public static function isValidGrade(mixed $value): bool
    {
        if (!is_numeric($value)) {
            return false;
        }
        $num = (float) $value;
        return $num >= 0.0 && $num <= 10.0;
    }

    /**
     * Verifica si el valor representa un entero positivo mayor que cero.
     */
    public static function isPositiveInt(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    /**
     * Valida texto que contenga únicamente letras (incluyendo acentos/ñ) y espacios simples entre palabras.
     */
    public static function isOnlyLetters(string $value, int $minLen = 2, int $maxLen = 80): bool
    {
        $clean = self::cleanString($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?:\s[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u', $clean) === 1;
    }

    /**
     * Valida identificador alfabético sin espacios ni dígitos (ej. letra de grupo A, B, C).
     */
    public static function isOnlyLettersNoSpace(string $value, int $minLen = 1, int $maxLen = 10): bool
    {
        $clean = trim($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+$/u', $clean) === 1;
    }

    /**
     * Valida que el valor sea un entero compuesto solo por dígitos dentro de un rango.
     */
    public static function isOnlyDigitsInRange(mixed $value, int $min = 1, int $max = PHP_INT_MAX): bool
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || preg_match('/^\d+$/', $raw) !== 1) {
            return false;
        }
        $num = (int) $raw;
        return $num >= $min && $num <= $max;
    }

    /**
     * Valida un número decimal (hasta 2 decimales) dentro de un rango.
     */
    public static function isDecimalInRange(mixed $value, float $min, float $max): bool
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $raw) !== 1) {
            return false;
        }
        $num = (float) $raw;
        return $num >= $min && $num <= $max;
    }

    /**
     * Valida clave institucional alfanumérica (A-Z, 0-9 y guion).
     */
    public static function isValidClave(string $value): bool
    {
        $clean = strtoupper(trim($value));
        return preg_match('/^[A-Z0-9-]{3,20}$/', $clean) === 1;
    }

    /**
     * Valida nombre de materia (letras, espacios, paréntesis, puntos y guiones; sin dígitos).
     */
    public static function isValidMateriaNombre(string $value): bool
    {
        $clean = self::cleanString($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < 2 || $len > 120) {
            return false;
        }
        return preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s().-]+$/u', $clean) === 1
            && preg_match('/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]{2,}/u', $clean) === 1;
    }

    /**
     * Valida texto descriptivo que contenga al menos 2 letras (rechaza entradas solo numéricas o símbolos).
     */
    public static function isValidDescriptiveText(string $value, int $minLen = 2, int $maxLen = 255): bool
    {
        $clean = self::cleanString($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]{2,}/u', $clean) === 1;
    }

    /**
     * Valida nombre de ciclo escolar (formato YYYY-YYYY con año fin > año inicio).
     */
    public static function isValidCicloNombre(string $value): bool
    {
        $clean = self::cleanString($value);
        if (preg_match('/^(\d{4})-(\d{4})$/', $clean, $m) !== 1) {
            return false;
        }
        return (int) $m[2] > (int) $m[1];
    }

    /**
     * Valida archivos Excel (.xlsx / .xls) verificando errores de carga, peso y MIME real.
     *
     * @return array{valid: bool, error: ?string}
     */
    public static function validateExcelUpload(array $file, int $maxBytes = 5242880): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Parámetro de archivo inválido.'];
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'Error al subir el archivo (código ' . (int) $file['error'] . ').'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['valid' => false, 'error' => 'El archivo excede el tamaño máximo permitido (5 MB) o está vacío.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['valid' => false, 'error' => 'Archivo temporal no válido.'];
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            return ['valid' => false, 'error' => 'Solo se permiten archivos Excel (.xlsx o .xls).'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel',
            'application/zip',
            'application/octet-stream',
        ];

        if (!in_array($mime, $allowedMimes, true)) {
            return ['valid' => false, 'error' => 'El tipo MIME del archivo no corresponde a un documento Excel válido.'];
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * Decodifica el cuerpo JSON de la petición o retorna $_POST si es formulario tradicional.
     */
    public static function getJsonInput(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw === false || trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }
}
