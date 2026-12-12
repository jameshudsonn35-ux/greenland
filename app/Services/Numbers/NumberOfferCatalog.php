<?php

namespace App\Services\Numbers;

use App\Models\CurrencySetting;
use App\Support\Numbers\NumberUi;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Customer-facing list of orderable activation offers for one country + app.
 * Display only: NumberPurchaseService re-checks everything at purchase time.
 * Provider identity and cost never leave this class.
 */
final class NumberOfferCatalog
{
    public function __construct(private readonly NumberPricing $pricing) {}

    /**
     * @return list<array{id:int, price:string, currency:string, operator:?string, success:?int, stock:?int, window_minutes:int, retry:bool, tags:list<string>, amount:string}>
     */
    public function forSelection(string $iso2, string $serviceSlug): array
    {
        $iso2 = strtoupper(trim($iso2));

        if (preg_match('/^[A-Z]{2}$/', $iso2) !== 1 || preg_match('/^[a-z0-9-]{1,80}$/', $serviceSlug) !== 1) {
            return [];
        }

        return Cache::remember("numbers.offers.{$iso2}.{$serviceSlug}", 20, fn (): array => $this->load($iso2, $serviceSlug));
    }

    /** @return list<array<string, mixed>> */
    private function load(string $iso2, string $serviceSlug): array
    {
        $rows = DB::table('number_offers as o')
            ->join('number_services as s', 's.id', '=', 'o.number_service_id')
            ->join('countries as c', 'c.id', '=', 'o.country_id')
            ->join('providers as p', 'p.id', '=', 'o.provider_id')
            ->join('number_provider_services as ps', 'ps.id', '=', 'o.number_provider_service_id')
            ->join('number_provider_countries as pc', 'pc.id', '=', 'o.number_provider_country_id')
            ->where('s.slug', $serviceSlug)
            ->where('s.is_active', true)
            ->where('c.iso2', $iso2)
            ->where('c.is_active', true)
            ->where('o.number_type', 'activation')
            ->where('o.is_active', true)
            ->where('o.is_visible', true)
            ->where('o.review_status', (string) config('numbers.offers.approved_review_status', 'approved'))
            ->whereColumn('o.sell_currency', 'o.provider_currency') // no FX support yet
            ->where('ps.is_active', true)
            ->where('pc.is_active', true)
            ->where('p.is_enabled', true)
            ->where('p.in_maintenance', false)
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.commercial_approved_at')
            ->whereIn('p.health_status', ['healthy', 'degraded', 'unknown'])
            ->where(fn ($q) => $q->whereNull('o.stock_count')->orWhere('o.stock_count', '>', 0))
            ->orderByDesc('o.priority')
            ->orderBy('o.sell_price')
            ->limit(max(1, (int) config('numbers.offers.max_shown', 12)))
            ->get([
                'o.id', 'o.operator', 'o.sell_price', 'o.sell_currency', 'o.provider_cost', 'o.stock_count',
                'o.stock_synced_at', 'o.success_rate', 'o.activation_ttl_seconds', 'o.allows_retry_sms',
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $orderable = CurrencySetting::query()
            ->whereIn('currency_code', $rows->pluck('sell_currency')->map(fn ($c) => strtoupper((string) $c))->unique()->all())
            ->whereHas('currency', fn ($query) => $query->where('is_active', true))
            ->where('enabled_for_checkout', true)
            ->where('enabled_for_refunds', true)
            ->where('in_maintenance', false)
            ->pluck('currency_code')
            ->map(fn ($c) => strtoupper((string) $c))
            ->all();

        $freshAfter = CarbonImmutable::now()->subMinutes(max(1, (int) config('numbers.offers.max_stock_age_minutes', 30)));
        $offers = [];

        foreach ($rows as $row) {
            $currency = strtoupper((string) $row->sell_currency);
            $charge = $this->pricing->charge((string) $row->sell_price, $currency);

            if (! in_array($currency, $orderable, true) || $charge === null) {
                continue;
            }

            // Never offer a price below what the provider charges us.
            if (BigDecimal::of($charge)->isLessThan(BigDecimal::of((string) $row->provider_cost))) {
                continue;
            }

            $stockIsFresh = $row->stock_count !== null
                && $row->stock_synced_at !== null
                && CarbonImmutable::parse($row->stock_synced_at)->greaterThanOrEqualTo($freshAfter);

            $offers[] = [
                'id' => (int) $row->id,
                'price' => NumberUi::money($charge, $currency),
                'currency' => $currency,
                'operator' => ($row->operator === null || $row->operator === 'any' || $row->operator === '') ? null : 'Route '.$row->operator,
                'success' => $row->success_rate !== null ? (int) round((float) $row->success_rate) : null,
                'stock' => $stockIsFresh ? (int) $row->stock_count : null,
                'window_minutes' => max(1, (int) ceil(((int) $row->activation_ttl_seconds) / 60)),
                'retry' => (bool) $row->allows_retry_sms,
                'tags' => [],
                'amount' => $charge,
            ];
        }

        return $this->tag($offers);
    }

    /**
     * @param  list<array<string, mixed>>  $offers
     * @return list<array<string, mixed>>
     */
    private function tag(array $offers): array
    {
        if (count($offers) < 2) {
            return $offers;
        }

        $currency = $offers[0]['currency'];
        $cheapest = null;
        $best = null;
        $bestCount = 0;

        foreach ($offers as $index => $offer) {
            if ($offer['currency'] === $currency
                && ($cheapest === null || BigDecimal::of($offer['amount'])->isLessThan(BigDecimal::of($offers[$cheapest]['amount'])))) {
                $cheapest = $index;
            }

            if ($offer['success'] !== null) {
                if ($best === null || $offer['success'] > $offers[$best]['success']) {
                    $best = $index;
                    $bestCount = 1;
                } elseif ($offer['success'] === $offers[$best]['success']) {
                    $bestCount++;
                }
            }
        }

        if ($cheapest !== null) {
            $offers[$cheapest]['tags'][] = 'Best price';
        }

        if ($best !== null && $bestCount === 1) {
            $offers[$best]['tags'][] = 'Highest success';
        }

        return $offers;
    }
}