<?php

namespace App\Support\Marketplace;

use Brick\Math\BigDecimal;
use InvalidArgumentException;

/** Exact decimal arithmetic for prices and fees. Floats never touch money. */
final class MoneyMath
{
    /** Normalises DB values (PDO may return floats on SQLite) to a plain decimal string. */
    public static function normalize(mixed $value): string
    {
        return is_float($value) ? number_format($value, 8, '.', '') : trim((string) $value);
    }

    public static function decimal(mixed $value): BigDecimal
    {
        if ($value instanceof BigDecimal) {
            return $value;
        }

        $text = self::normalize($value);

        if (preg_match('/^\d{1,24}(\.\d{1,18})?$/', $text) !== 1) {
            throw new InvalidArgumentException('Invalid amount.');
        }

        return BigDecimal::of($text);
    }

    public static function tryDecimal(mixed $value): ?BigDecimal
    {
        if (! is_scalar($value) && ! $value instanceof BigDecimal) {
            return null;
        }

        try {
            return self::decimal($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** Round to $scale decimals. Modes: half_up, down, up. */
    public static function round(mixed $value, int $scale, string $mode = 'half_up'): BigDecimal
    {
        $scale = max(0, min(12, $scale));
        $factor = BigDecimal::of('1'.str_repeat('0', $scale));
        $shifted = self::decimal($value)->multipliedBy($factor);
        $integral = BigDecimal::of($shifted->getIntegralPart());
        $fraction = $shifted->getFractionalPart();
        $hasFraction = $fraction->compareTo(0) !== 0;

        $increment = match ($mode) {
            'down' => false,
            'up' => $hasFraction,
            default => $fraction->compareTo('0.5') >= 0,
        };

        if ($increment) {
            $integral = $integral->plus(1);
        }

        return $integral->withPointMovedLeft($scale);
    }

    public static function percent(mixed $amount, mixed $percent, int $scale, string $mode = 'half_up'): BigDecimal
    {
        return self::round(
            self::decimal($amount)->multipliedBy(self::decimal($percent))->dividedByExact(100),
            $scale,
            $mode,
        );
    }

    public static function format(mixed $value, int $scale): string
    {
        $rounded = self::round($value, $scale);
        $integer = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $rounded->getIntegralPart());
        $fraction = explode('.', (string) $rounded, 2)[1] ?? '';

        return $fraction === '' ? $integer : $integer.'.'.$fraction;
    }
}