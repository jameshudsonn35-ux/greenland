<?php

namespace App\Support\Marketplace;

use Illuminate\Support\Facades\DB;
use App\Models\Currency;

/** Formats an amount using the currencies table (symbol and decimal places), with safe fallbacks. */
final class MoneyFormatter
{
    /** @var array<string, object{code: string, symbol: ?string, decimals: int}> */
    private static array $cache = [];

    public static function currency(string $code): object
    {
        $code = strtoupper($code);

        return self::$cache[$code] ??= self::lookup($code);
    }

    public static function format(mixed $amount, string $code): string
    {
        $currency = self::currency($code);
        $text = MoneyMath::format($amount, $currency->decimals);

        return $currency->symbol !== null && mb_strlen($currency->symbol) <= 3
            ? $currency->symbol.$text
            : $text.' '.$currency->code;
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    private static function lookup(string $code): object
    {
        $row = Currency::where('code', $code)->first();

        return (object) [
            'code' => $code,
            'symbol' => isset($row->symbol) && $row->symbol !== '' ? (string) $row->symbol : null,
            'decimals' => isset($row->decimal_places) ? max(0, min(8, (int) $row->decimal_places)) : 2,
        ];
    }
}