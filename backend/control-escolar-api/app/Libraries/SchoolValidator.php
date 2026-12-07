<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use DateTimeImmutable;
use finfo;

/**
 * Validaciones del lado del servidor equivalentes a core/Validator.php del sistema original.
 */
final class SchoolValidator
{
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

    public static function isValidDate(string $date, string $format = 'Y-m-d'): bool
    {
        $dt = DateTimeImmutable::createFromFormat($format, trim($date));
        return $dt !== false && $dt->format($format) === trim($date);
    }

    public static function isValidGrade(mixed $value): bool
    {
        if (!is_numeric($value)) {
            return false;
        }
        $num = (float) $value;
        return $num >= 0.0 && $num <= 10.0;
    }

    public static function isPositiveInt(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public static function isOnlyLetters(string $value, int $minLen = 2, int $maxLen = 80): bool
    {
        $clean = self::cleanString($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?:\s[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u', $clean) === 1;
    }

    public static function isOnlyLettersNoSpace(string $value, int $minLen = 1, int $maxLen = 10): bool
    {
        $clean = trim($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+$/u', $clean) === 1;
    }

    public static function isOnlyDigitsInRange(mixed $value, int $min = 1, int $max = PHP_INT_MAX): bool
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || preg_match('/^\d+$/', $raw) !== 1) {
            return false;
        }
        $num = (int) $raw;
        return $num >= $min && $num <= $max;
    }

    public static function isDecimalInRange(mixed $value, float $min, float $max): bool
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $raw) !== 1) {
            return false;
        }
        $num = (float) $raw;
        return $num >= $min && $num <= $max;
    }

    public static function isValidClave(string $value): bool
    {
        $clean = strtoupper(trim($value));
        return preg_match('/^[A-Z0-9-]{3,20}$/', $clean) === 1;
    }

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

    public static function isValidDescriptiveText(string $value, int $minLen = 2, int $maxLen = 255): bool
    {
        $clean = self::cleanString($value);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $minLen || $len > $maxLen) {
            return false;
        }
        return preg_match('/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]{2,}/u', $clean) === 1;
    }

    public static function isValidCicloNombre(string $value): bool
    {
        $clean = self::cleanString($value);
        if (preg_match('/^(\d{4})-(\d{4})$/', $clean, $m) !== 1) {
            return false;
        }
        return (int) $m[2] > (int) $m[1];
    }

    /**
     * Valida archivo Excel subido mediante UploadedFile de CodeIgniter 4.
     *
     * @return array{valid: bool, error: ?string}
     */
    public static function validateExcelUpload(?UploadedFile $file, int $maxBytes = 5242880): array
    {
        if (!$file || !$file->isValid()) {
            return ['valid' => false, 'error' => 'Archivo inválido o error al subir el archivo.'];
        }

        if ($file->getSize() <= 0 || $file->getSize() > $maxBytes) {
            return ['valid' => false, 'error' => 'El archivo excede el tamaño máximo permitido (5 MB) o está vacío.'];
        }

        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            return ['valid' => false, 'error' => 'Solo se permiten archivos Excel (.xlsx o .xls).'];
        }

        $tmpPath = $file->getTempName();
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
}
