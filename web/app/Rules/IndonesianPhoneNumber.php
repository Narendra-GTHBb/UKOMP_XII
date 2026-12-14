<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor WhatsApp/HP Indonesia: 08xxx, 628xxx, atau +628xxx.
 * Spasi, tanda hubung, titik, dan kurung diabaikan saat validasi.
 */
class IndonesianPhoneNumber implements ValidationRule
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($value));

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Nomor HP harus berupa teks.');

            return;
        }

        $normalized = self::normalize($value);

        if ($normalized === null) {
            $fail('Nomor HP wajib diisi.');

            return;
        }

        if (preg_match('/^08[0-9]{8,13}$/', $normalized) !== 1) {
            $fail('Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx, 628xxxxxxxxxx, atau +628xxxxxxxxxx.');
        }
    }
}
