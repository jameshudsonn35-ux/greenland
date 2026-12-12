<?php

namespace App\Models\Concerns;

/**
 * Phone numbers are stored encrypted (cast on the model), plus a masked display value and an
 * HMAC hash so admins can search and detect abuse without decrypting.
 */
trait HasEncryptedPhoneNumber
{
    public static function normalizePhoneNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return $digits === '' ? '' : '+'.$digits;
    }

    public static function maskPhoneNumber(string $phone): string
    {
        $digits = ltrim(static::normalizePhoneNumber($phone), '+');
        $length = strlen($digits);

        if ($length === 0) {
            return '';
        }

        if ($length <= 5) {
            return '+'.str_repeat('*', $length);
        }

        return '+'.substr($digits, 0, 3).str_repeat('*', $length - 5).substr($digits, -2);
    }

    public static function hashPhoneNumber(string $phone): string
    {
        return hash_hmac('sha256', static::normalizePhoneNumber($phone), (string) config('app.key'));
    }

    public function fillPhoneNumber(string $phone): static
    {
        $normalized = static::normalizePhoneNumber($phone);

        $this->phone_number = $normalized;
        $this->phone_number_masked = static::maskPhoneNumber($normalized);
        $this->phone_number_hash = static::hashPhoneNumber($normalized);

        return $this;
    }
}