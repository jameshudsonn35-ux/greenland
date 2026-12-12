<?php

namespace App\Support\Money;

use App\Models\Currency;

/**
 * Resolves display metadata (symbol, decimal places) for currency codes and builds Money values.
 * Missing metadata falls back to two decimals and no symbol, so a gap in the catalog never breaks a page.
 */
final class CurrencyCatalog
{
    /** @var array<string, array{decimals: int, symbol: ?string}> */
    private array $meta = [];

    /** @param  iterable<mixed>  $codes */
    public function preload(iterable $codes): void
    {
        $wanted = [];

        foreach ($codes as $code) {
            if (is_string($code) && $code !== '' && ! isset($this->meta[$code])) {
                $wanted[$code] = true;
            }
        }

        if ($wanted === []) {
            return;
        }

        foreach (Currency::query()->whereIn('code', array_keys($wanted))->get() as $currency) {
            $decimals = $currency->getAttribute('decimal_places');
            $symbol = $currency->getAttribute('symbol');

            $this->meta[(string) $currency->getAttribute('code')] = [
                'decimals' => is_numeric($decimals) ? max(0, min(Money::MAX_DECIMALS, (int) $decimals)) : 2,
                'symbol' => is_string($symbol) && $symbol !== '' ? $symbol : null,
            ];
        }

        foreach (array_keys($wanted) as $code) {
            $this->meta[$code] ??= ['decimals' => 2, 'symbol' => null];
        }
    }

    /** Accepts DECIMAL strings, ints and floats as returned by different database drivers. */
    public function money(mixed $amount, string $code): Money
    {
        $this->preload([$code]);

        $meta = $this->meta[$code];

        return Money::fromDecimal($this->normalise($amount), $code, $meta['decimals'], $meta['symbol']);
    }

    public function zero(string $code): Money
    {
        return $this->money('0', $code);
    }

    private function normalise(mixed $amount): string
    {
        $value = match (true) {
            is_string($amount) => trim($amount),
            is_int($amount) => (string) $amount,
            is_float($amount) => number_format($amount, 8, '.', ''),
            default => '0',
        };

        return preg_match('/^-?\d+(\.\d+)?$/', $value) ? $value : '0';
    }
}