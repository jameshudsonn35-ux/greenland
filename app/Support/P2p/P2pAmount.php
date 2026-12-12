<?php

namespace App\Support\P2p;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/** Exact decimals for logic. The format methods are display only: amounts stay decimal strings everywhere else. */
final class P2pAmount
{
    public static function decimal(mixed $value): BigDecimal
    {
        if ($value instanceof BigDecimal) {
            return $value;
        }

        $text = is_float($value) ? number_format($value, 18, '.', '') : trim((string) $value);

        if (preg_match('/^\d{1,28}(\.\d{1,18})?$/', $text) !== 1) {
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

    public static function fiat(BigDecimal|string $value, int $decimals = 2): string
    {
        $precision = max(0, min(8, $decimals));
        $text = (string) self::decimal($value)->toScale($precision, RoundingMode::HalfUp);
        [$integer, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        $integer = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $integer);
        $fraction = rtrim($fraction, '0');

        return $fraction === '' ? $integer : $integer.'.'.$fraction;
    }

    public static function crypto(BigDecimal|string $value, int $maxDecimals = 6): string
    {
        [$int, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
        $int = ltrim($int, '0') === '' ? '0' : ltrim($int, '0');
        $int = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $int);
        $fraction = rtrim(substr($fraction, 0, max(0, $maxDecimals)), '0');

        return $fraction === '' ? $int : $int.'.'.$fraction;
    }
}
