<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nama orang: hanya huruf (termasuk huruf beraksen), spasi, titik,
 * apostrof, dan tanda hubung. Angka dan simbol lain ditolak.
 */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Nama harus berupa teks.');

            return;
        }

        $name = trim($value);
        $length = mb_strlen($name);

        if ($length < 2) {
            $fail('Nama minimal 2 karakter.');

            return;
        }

        if ($length > 120) {
            $fail('Nama maksimal 120 karakter.');

            return;
        }

        if (preg_match('/\d/u', $name) === 1) {
            $fail('Nama tidak boleh mengandung angka.');

            return;
        }

        if (preg_match("/^[\p{L}\p{M} .'\-]+$/u", $name) !== 1) {
            $fail('Nama hanya boleh berisi huruf, spasi, titik, apostrof, atau tanda hubung.');
        }
    }
}
