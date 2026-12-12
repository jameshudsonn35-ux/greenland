<?php

namespace App\Services\Boost;

use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;

/** The only place a boosting price is computed: always from the database, never from the browser. */
final class BoostQuoter
{
    public function __construct(private readonly BoostRouter $router) {}

    /** @return array{min: int, max: int, currency: string}|null */
    public function bounds(int $serviceId): ?array
    {
        $loaded = $this->load($serviceId);

        return $loaded === null ? null : ['min' => $loaded['min'], 'max' => $loaded['max'], 'currency' => $loaded['currency']];
    }

    /** @throws BoostOrderException */
    public function quote(int $serviceId, int $quantity, bool $lock = false): BoostQuote
    {
        $loaded = $this->load($serviceId, $lock) ?? throw BoostOrderException::unavailable();
        $row = $loaded['row'];

        if ($quantity < $loaded['min'] || $quantity > $loaded['max']) {
            throw BoostOrderException::quantity($loaded['min'], $loaded['max']);
        }

        $currency = $loaded['currency'];
        $scale = MoneyFormatter::currency($currency)->decimals;
        $total = MoneyMath::round(MoneyMath::decimal($row->unit_price)->multipliedBy($quantity), $scale, 'half_up');

        if ($total->isZero()) {
            throw BoostOrderException::tooSmall();
        }

        return new BoostQuote(
            serviceId: (int) $row->id,
            title: (string) $row->title,
            platformCode: (string) $row->platform_code,
            platformName: (string) $row->platform_name,
            serviceType: (string) $row->service_type,
            currency: $currency,
            unitPrice: MoneyMath::normalize($row->unit_price),
            quantity: $quantity,
            total: (string) $total,
            min: $loaded['min'],
            max: $loaded['max'],
            refill: (bool) $row->refill_supported,
            cancel: (bool) $row->cancel_supported,
            guaranteeDays: $row->guarantee_days !== null ? (int) $row->guarantee_days : null,
            estimate: ($row->delivery_estimate ?? '') !== '' ? (string) $row->delivery_estimate : null,
            imagePath: ($row->media_type ?? 'none') === 'image' ? ($row->image ?: null) : null,
        );
    }

    /** @return array{row: object, currency: string, min: int, max: int}|null */
    private function load(int $serviceId, bool $lock = false): ?array
    {
        $row = DB::table('boost_services as bs')
            ->join('social_media_platforms as pl', 'pl.id', '=', 'bs.platform_id')
            ->where('bs.id', $serviceId)
            ->where('bs.status', 'active')
            ->where(fn ($q) => $q->whereNull('bs.published_at')->orWhere('bs.published_at', '<=', now()))
            ->where('pl.is_active', true)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first([
                'bs.id', 'bs.title', 'bs.unit_price', 'bs.currency_code', 'bs.min_quantity', 'bs.max_quantity', 'bs.delivery_estimate', 'bs.media_type', 'bs.image',
                'bs.service_type', 'bs.refill_supported', 'bs.cancel_supported', 'bs.guarantee_days',
                'pl.code as platform_code', 'pl.name as platform_name',
            ]);

        if ($row === null) {
            return null;
        }

        $currency = strtoupper((string) $row->currency_code);
        $mappings = $this->router->mappings($serviceId, $currency);

        if ($mappings === []) {
            return null;
        }

        $m = $mappings[0];
        $min = max(1, (int) $row->min_quantity, (int) ($m->min_quantity ?? 1));
        $max = min(
            $row->max_quantity !== null ? (int) $row->max_quantity : PHP_INT_MAX,
            $m->max_quantity !== null ? (int) $m->max_quantity : PHP_INT_MAX,
            (int) config('boost.limits.max_quantity', 10000000),
        );

        return $min > $max ? null : ['row' => $row, 'currency' => $currency, 'min' => $min, 'max' => $max];
    }
}
