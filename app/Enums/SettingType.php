<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

enum SettingType: string
{
    use EnumHelpers;

    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Select = 'select';
    case Json = 'json';
    case Color = 'color';
    case Image = 'image';
    case Email = 'email';
    case Url = 'url';
    case Encrypted = 'encrypted';
    case Password = 'password';
    case Phone = 'phone';

    public function defaultRules(): string
    {
        return match ($this) {
            self::Boolean => 'boolean',
            self::Number, self::Decimal => 'numeric',
            self::Email => 'email',
            self::Url => 'url',
            self::Json => 'json',
            default => 'string',
        };
    }

    /** Convert the stored string into a usable PHP value. */
    public function cast(?string $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($this) {
            self::Number => is_numeric($raw) ? $raw + 0 : null,
            // Decimals stay numeric strings so money maths never touches floats.
            self::Decimal => is_numeric($raw) ? $raw : null,
            self::Boolean => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            self::Json => json_decode($raw, true),
            self::Encrypted => $this->decrypt($raw),
            default => $raw,
        };
    }

    /** Convert a PHP value into the string we store. */
    public function serialize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($this) {
            self::Boolean => $value ? '1' : '0',
            self::Json => is_string($value) ? $value : json_encode($value),
            self::Encrypted => Crypt::encryptString((string) $value),
            default => (string) $value,
        };
    }

    private function decrypt(string $raw): ?string
    {
        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return null;
        }
    }
}