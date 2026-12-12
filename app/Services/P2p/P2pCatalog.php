<?php

namespace App\Services\P2p;

use App\Models\User;
use App\Support\P2p\P2pAmount;
use App\Support\P2p\P2pFilters;
use App\Support\P2p\P2pOffer;
use App\Support\P2p\P2pStateMap;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Read side of the P2P board. Seller profile lookup selects only avatar data, never emails. */
final class P2pCatalog
{
    private const AVAILABLE = '(a.total_qty - a.reserved_qty - a.sold_qty)';

    /** Only ads from approved merchants, on active assets and networks, with inventory a buyer could still use. */
    private function live(): Builder
    {
        return DB::table('p2p_ads as a')
            ->join('p2p_merchants as m', 'm.user_id', '=', 'a.user_id')
            ->join('p2p_assets as s', 's.id', '=', 'a.p2p_asset_id')
            ->join('p2p_networks as n', 'n.id', '=', 'a.p2p_network_id')
            ->join('p2p_asset_networks as an', 'an.id', '=', 'a.p2p_asset_network_id')
            ->where('a.status', P2pStateMap::AD_ACTIVE)
            ->where('a.side', P2pStateMap::SIDE_SELL)
            ->where('m.status', P2pStateMap::MERCHANT_APPROVED)
            ->where('s.is_active', true)
            ->where('n.is_active', true)
            ->where('an.is_active', true)
            ->whereRaw(self::AVAILABLE.' > 0')
            ->whereRaw(self::AVAILABLE.' * a.price >= a.min_fiat_amount')
            ->where(fn (Builder $q) => $q->whereNull('a.published_at')->orWhere('a.published_at', '<=', now()));
    }

    public function board(P2pFilters $f, int $perPage, int $page, ?int $viewerId): LengthAwarePaginator
    {
        $query = $this->live()
            ->select([
                'a.reference', 'a.user_id', 'a.fiat_currency', 'a.price', 'a.total_qty', 'a.reserved_qty', 'a.sold_qty',
                'a.min_fiat_amount', 'a.max_fiat_amount', 'a.fulfil_minutes', 'a.terms', 'a.require_verified_buyer',
                's.symbol', 's.decimals', 'n.code as network_code', 'n.name as network_name',
                'm.display_name', 'm.completed_count', 'm.cancelled_count', 'm.positive_count', 'm.negative_count',
                'm.release_seconds_total', 'm.release_samples',
            ])
            ->whereRaw('UPPER(s.symbol) = ?', [$f->asset])
            ->where('a.fiat_currency', $f->fiat);

        if ($f->network !== null) {
            $query->whereRaw('UPPER(n.code) = ?', [$f->network]);
        }

        if ($f->amount !== null) {
            $query->where('a.min_fiat_amount', '<=', $f->amount)
                ->where('a.max_fiat_amount', '>=', $f->amount)
                ->whereRaw(self::AVAILABLE.' * a.price >= ?', [$f->amount]); // filter only: money is never computed in SQL
        }

        if ($f->minTrades !== null) {
            $query->where('m.completed_count', '>=', $f->minTrades);
        }

        if ($f->minRate !== null) {
            $query->whereRaw('(m.completed_count * 100) >= (? * (m.completed_count + m.cancelled_count))', [$f->minRate])
                ->whereRaw('(m.completed_count + m.cancelled_count) > 0');
        }

        match ($f->sort) {
            'trades' => $query->orderByDesc('m.completed_count')->orderBy('a.price'),
            'rate' => $query->orderByRaw('(m.completed_count * 100.0 / NULLIF(m.completed_count + m.cancelled_count, 0)) DESC')
                ->orderByDesc('m.completed_count')->orderBy('a.price'),
            default => $query->orderBy('a.price')->orderByDesc('m.completed_count'),
        };

        $paginator = $query->orderBy('a.id')->paginate(max(1, min(30, $perPage)), ['*'], 'page', max(1, $page));

        $decimals = DB::table('currencies')
            ->whereIn('code', $paginator->getCollection()->pluck('fiat_currency')->unique()->all())
            ->pluck('decimal_places', 'code')->all();
        $sellerIds = $paginator->getCollection()->pluck('user_id')->unique()->all();
        $avatarUrls = [];

        if ($sellerIds !== []) {
            $sellerProfiles = User::query()
                ->select(['id', 'avatar'])
                ->whereIn('id', $sellerIds)
                ->get();

            foreach ($sellerProfiles as $sellerProfile) {
                $avatarUrls[$sellerProfile->getKey()] = $sellerProfile->avatarUrl();
            }
        }

        return $paginator->through(fn (object $row) => $this->offer(
            $row,
            $decimals,
            $viewerId,
            $avatarUrls[$row->user_id] ?? null,
        ));
    }

    /** @return array{assets: array<string, string>, fiats: list<string>, networks: array<string, string>} */
    public function facets(P2pFilters $f): array
    {
        $assets = $this->live()->select('s.symbol', 's.name')->distinct()->orderBy('s.symbol')->get()
            ->pluck('name', 'symbol')->map(fn ($n) => (string) $n)->all();

        $forAsset = fn () => $this->live()->whereRaw('UPPER(s.symbol) = ?', [$f->asset]);

        $fiats = $forAsset()->distinct()->orderBy('a.fiat_currency')->pluck('a.fiat_currency')->map(fn ($c) => (string) $c)->all();

        $networks = $forAsset()->where('a.fiat_currency', $f->fiat)
            ->select('n.code', 'n.name')->distinct()->orderBy('n.code')->get()
            ->pluck('name', 'code')->map(fn ($n) => (string) $n)->all();

        return ['assets' => $assets, 'fiats' => $fiats, 'networks' => $networks];
    }

    /** @param array<string, mixed> $decimals */
    private function offer(object $r, array $decimals, ?int $viewerId, ?string $avatarUrl): P2pOffer
    {
        $scale = (int) ($decimals[$r->fiat_currency] ?? 2);
        $price = P2pAmount::tryDecimal($r->price) ?? P2pAmount::decimal('0');
        $available = P2pAmount::decimal($r->total_qty)->minus(P2pAmount::decimal($r->reserved_qty))->minus(P2pAmount::decimal($r->sold_qty));
        $availableFiat = $available->multipliedBy($price);
        $max = P2pAmount::decimal($r->max_fiat_amount);
        $effectiveMax = $availableFiat->isLessThan($max) ? $availableFiat : $max;

        $done = (int) $r->completed_count;
        $cancelled = (int) $r->cancelled_count;
        $positive = (int) $r->positive_count;
        $negative = (int) $r->negative_count;
        $samples = (int) $r->release_samples;
        return new P2pOffer(
            reference: (string) $r->reference,
            merchant: (string) $r->display_name,
            avatarUrl: $avatarUrl,
            completionRate: $done + $cancelled > 0 ? intdiv($done * 100, $done + $cancelled) : null,
            positiveRate: $positive + $negative > 0 ? intdiv($positive * 100, $positive + $negative) : null,
            trades: $done,
            releaseMinutes: $samples > 0 ? max(1, (int) round(((int) $r->release_seconds_total) / $samples / 60)) : null,
            asset: strtoupper((string) $r->symbol),
            network: (string) $r->network_name,
            fiat: (string) $r->fiat_currency,
            priceLabel: P2pAmount::fiat($price, $scale),
            availableLabel: P2pAmount::crypto($available, min(6, (int) $r->decimals)),
            minLabel: P2pAmount::fiat(P2pAmount::decimal($r->min_fiat_amount), $scale),
            maxLabel: P2pAmount::fiat($effectiveMax, $scale),
            fulfilMinutes: (int) $r->fulfil_minutes,
            terms: ($r->terms ?? '') !== '' ? (string) $r->terms : null,
            verifiedBuyersOnly: (bool) $r->require_verified_buyer,
            isOwn: $viewerId !== null && (int) $r->user_id === $viewerId,
        );
    }
}