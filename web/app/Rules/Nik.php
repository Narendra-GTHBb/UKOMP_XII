<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * NIK Indonesia: 16 digit, kode provinsi wajar, dan tanggal lahir valid.
 * Digit 7-12 berisi DDMMYY; untuk perempuan tanggal ditambah 40.
 */
class Nik implements ValidationRule
{
    public static function isValid(string $nik): bool
    {
        if (strlen($nik) !== 16 || ! ctype_digit($nik)) {
            return false;
        }

        if (count(array_unique(str_split($nik))) === 1) {
            return false;
        }

        $province = (int) substr($nik, 0, 2);
        if ($province < 11 || $province > 94) {
            return false;
        }

        $day = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $year = (int) substr($nik, 10, 2);

        if ($day > 40) {
            $day -= 40;
        }

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return false;
        }

        $currentYear = (int) now()->format('Y');
        $fullYear = ($year <= $currentYear % 100) ? 2000 + $year : 1900 + $year;

        if (! checkdate($month, $day, $fullYear)) {
            return false;
        }

        $birthDate = sprintf('%04d-%02d-%02d', $fullYear, $month, $day);

        return $birthDate <= now()->toDateString() && $fullYear >= $currentYear - 120;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('NIK tidak valid. Gunakan 16 digit NIK dengan tanggal lahir yang benar.');
        }
    }
}
