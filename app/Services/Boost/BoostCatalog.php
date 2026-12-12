<?php

namespace App\Services\Boost;

use App\Enums\SocialMediaServiceType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read side for the dedicated Boost catalog: only services that are actually available to buy. */
final class BoostCatalog
{
    public function __construct(private readonly BoostProviderManager $providers) {}

    private function sellable(): Builder
    {
        $providerSlugs = array_map(fn (object $candidate): string => $candidate->slug, $this->providers->orderableCandidates());

        return DB::table('boost_services as bs')
            ->join('social_media_platforms as pl', 'pl.id', '=', 'bs.platform_id')
            ->where('bs.status', 'active')
            ->where(fn ($q) => $q->whereNull('bs.published_at')->orWhere('bs.published_at', '<=', now()))
            ->where('pl.is_active', true)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))
                ->from('provider_service_mappings as m')
                ->join('providers as p', 'p.id', '=', 'm.provider_id')
                ->whereColumn('m.boost_service_id', 'bs.id')
                ->where('m.capability', (string) config('boost.capability', 'social_engagement'))
                ->whereIn('p.slug', $providerSlugs)
                ->where('p.is_enabled', true)
                ->where('m.is_active', true)
                ->where('m.policy_status', 'approved')
                ->where('m.test_status', 'passed'));
    }

    /** @return Collection<int, object> */
    public function platforms(): Collection
    {
        $cols = ['pl.id', 'pl.code', 'pl.name', 'pl.media_type', 'pl.image', 'pl.image_alt', 'pl.icon', 'pl.glyph', 'pl.color', 'pl.sort_order'];

        return $this->sellable()->select([...$cols, DB::raw('count(distinct bs.id) as total')])
            ->groupBy($cols)->orderBy('pl.sort_order')->orderBy('pl.name')->get();
    }

    /** @return array<string, int> service type value => number of services, in enum order */
    public function types(string $platformCode): array
    {
        $counts = $this->sellable()->where('pl.code', $platformCode)
            ->select('bs.service_type', DB::raw('count(*) as total'))->groupBy('bs.service_type')->pluck('total', 'service_type');

        $out = [];

        foreach (SocialMediaServiceType::cases() as $case) {
            if (isset($counts[$case->value])) {
                $out[$case->value] = (int) $counts[$case->value];
            }
        }

        return $out;
    }

    /** @return Collection<int, object> */
    public function services(string $platformCode, string $type): Collection
    {
        return $this->sellable()->where('pl.code', $platformCode)->where('bs.service_type', $type)
            ->orderBy('bs.sort_order')->orderByDesc('bs.is_featured')->orderBy('bs.unit_price')->orderBy('bs.id')
            ->get([
                'bs.id', 'bs.title', 'bs.summary', 'bs.description', 'bs.unit_price as price', 'bs.currency_code',
                'bs.min_quantity', 'bs.max_quantity', 'bs.delivery_estimate', 'bs.service_type',
                'bs.refill_supported', 'bs.cancel_supported', 'bs.guarantee_days', 'bs.quality_notes',
                'bs.is_featured', 'pl.code as platform_code', 'pl.name as platform_name',
            ]);
    }
}
