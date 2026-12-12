<?php

namespace App\Services\Boost;

use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;

/** Picks the provider mappings that may fulfil a Boost service: default provider first, then priority. */
final class BoostRouter
{
    public function __construct(private readonly BoostProviderManager $providers) {}

    /**
     * @param  list<int>  $exclude  mapping ids already tried
     * @return list<object>
     */
    public function mappings(int $serviceId, string $currency, array $exclude = [], ?int $quantity = null): array
    {
        $rank = array_flip(array_map(fn ($c) => $c->slug, $this->providers->orderableCandidates()));

        $rows = DB::table('provider_service_mappings as m')
            ->join('providers as p', 'p.id', '=', 'm.provider_id')
            ->join('boost_services as bs', 'bs.id', '=', 'm.boost_service_id')
            ->where('m.boost_service_id', $serviceId)
            ->where('m.capability', (string) config('boost.capability', 'social_engagement'))
            ->where('m.is_active', true)
            ->where('m.policy_status', 'approved')
            ->where('m.test_status', 'passed')
            ->where('m.currency_code', strtoupper($currency))
            ->where('p.is_enabled', true)
            ->when($exclude !== [], fn ($q) => $q->whereNotIn('m.id', $exclude))
            ->get(['m.*', 'p.slug as provider_slug', 'bs.unit_price as sell_price']);

        return $rows
            ->filter(fn ($m) => isset($rank[$m->provider_slug])
                && $this->providers->isConfigured($m->provider_slug)
                && ! BoostPricing::belowCost(MoneyMath::normalize($m->sell_price), MoneyMath::normalize($m->provider_cost), (int) $m->cost_per_units)
                && ($quantity === null || (($m->min_quantity === null || $quantity >= (int) $m->min_quantity)
                    && ($m->max_quantity === null || $quantity <= (int) $m->max_quantity))))
            ->sortBy(fn ($m) => [$rank[$m->provider_slug], (int) ($m->priority ?? 100), (int) $m->id])
            ->values()
            ->all();
    }

    public static function sellable(object $mapping): bool
    {
        return (bool) $mapping->is_active && $mapping->policy_status === 'approved' && $mapping->test_status === 'passed';
    }
}
