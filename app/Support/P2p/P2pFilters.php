<?php

namespace App\Support\P2p;

/** Validated board input. Nothing from the URL reaches a query unchecked. */
final readonly class P2pFilters
{
    public function __construct(
        public string $mode,
        public string $asset,
        public string $fiat,
        public ?string $network,
        public ?string $amount,
        public string $sort,
        public ?int $minRate,
        public ?int $minTrades,
    ) {}

    /** @param array<string, mixed> $input */
    public static function sanitize(array $input, string $defaultAsset = 'USDT', string $defaultFiat = 'NGN'): self
    {
        $asset = strtoupper(trim((string) ($input['asset'] ?? '')));
        $asset = preg_match('/^[A-Z0-9]{2,12}$/', $asset) === 1 ? $asset : strtoupper($defaultAsset);

        $fiat = strtoupper(trim((string) ($input['fiat'] ?? '')));
        $fiat = preg_match('/^[A-Z]{3,10}$/', $fiat) === 1 ? $fiat : strtoupper($defaultFiat);

        $network = strtoupper(trim((string) ($input['network'] ?? '')));
        $network = preg_match('/^[A-Z0-9_-]{2,16}$/', $network) === 1 ? $network : null;

        $amount = P2pAmount::tryDecimal($input['amount'] ?? null);
        $amount = $amount !== null && $amount->isGreaterThan('0') && $amount->isLessThanOrEqualTo('1000000000000') ? (string) $amount : null;
        $minRate = filter_var($input['minRate'] ?? null, FILTER_VALIDATE_INT);
        $minRate = in_array($minRate, [90, 95, 98], true) ? $minRate : null;
        $minTrades = filter_var($input['minTrades'] ?? null, FILTER_VALIDATE_INT);
        $minTrades = in_array($minTrades, [10, 50, 100, 500], true) ? $minTrades : null;

        return new self(
            mode: ($input['mode'] ?? 'buy') === 'sell' ? 'sell' : 'buy',
            asset: $asset,
            fiat: $fiat,
            network: $network,
            amount: $amount,
            sort: in_array($input['sort'] ?? 'price', ['price', 'trades', 'rate'], true) ? $input['sort'] : 'price',
            minRate: $minRate,
            minTrades: $minTrades,
        );
    }

    public function isDefault(): bool
    {
        return $this->network === null
            && $this->amount === null
            && $this->minRate === null
            && $this->minTrades === null;
    }
}