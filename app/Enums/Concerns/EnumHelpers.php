<?php

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

trait EnumHelpers
{
    /** @return array<int, string|int> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, string> */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /** @return array<string|int, string> value => label, ready for select inputs */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    public function label(): string
    {
        return Str::headline($this->name);
    }

    public function is(self|string|int $other): bool
    {
        return $this === $other || $this->value === $other;
    }

    public function isNot(self|string|int $other): bool
    {
        return ! $this->is($other);
    }

    /** @param array<int, self|string|int> $cases */
    public function in(array $cases): bool
    {
        foreach ($cases as $case) {
            if ($this->is($case)) {
                return true;
            }
        }

        return false;
    }

    public static function tryFromValue(string|int|null $value, ?self $default = null): ?self
    {
        return $value === null ? $default : (self::tryFrom($value) ?? $default);
    }
}