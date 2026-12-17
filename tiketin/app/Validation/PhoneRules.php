<?php

namespace App\Validation;

class PhoneRules
{
    /**
     * Format valid:
     * 1. Internasional: +xx yyyy (kode negara 1-3 digit non-nol, 1 spasi, 6-14 digit nomor pelanggan non-nol, total digit 8-15)
     * 2. Indonesia:     08yyyy   (diawali 08 diikuti 8-13 digit angka, total 10-15 digit)
     */
    public const INTERNATIONAL_PATTERN = '/^\+[1-9][0-9]{0,2} [1-9][0-9]{5,13}$/';
    public const INDONESIA_PATTERN     = '/^08[0-9]{8,13}$/';
    public const HTML_PATTERN          = '(\+[1-9][0-9]{0,2} [1-9][0-9]{5,13}|08[0-9]{8,13})';

    public const ERROR_MESSAGE = 'Format nomor telepon tidak valid. Gunakan format internasional (+62 81234567890) atau format Indonesia (081234567890).';

    public function valid_phone(mixed $value, ?string &$error = null): bool
    {
        if (! is_string($value)) {
            $error = self::ERROR_MESSAGE;

            return false;
        }

        // Tolak input yang hanya berisi spasi; trim spasi tepi tidak menyembunyikan spasi kosong
        if ($value !== trim($value) && trim($value) === '') {
            $error = self::ERROR_MESSAGE;

            return false;
        }

        $trimmed = trim($value);

        if (preg_match(self::INDONESIA_PATTERN, $trimmed) === 1) {
            return true;
        }

        if (preg_match(self::INTERNATIONAL_PATTERN, $trimmed) === 1) {
            $digitsOnly = preg_replace('/\D+/', '', $trimmed) ?? '';
            $digitCount = strlen($digitsOnly);
            if ($digitCount >= 8 && $digitCount <= 15) {
                return true;
            }
        }

        $error = self::ERROR_MESSAGE;

        return false;
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
