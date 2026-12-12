<?php

namespace App\Models;

use App\Enums\P2pAdSide;
use App\Enums\P2pAdStatus;
use App\Enums\P2pPriceType;
use App\Support\P2p\P2pAmount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class P2pAd extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'side' => P2pAdSide::class,
            'status' => P2pAdStatus::class,
            'price_type' => P2pPriceType::class,
            'price' => 'decimal:8',
            'total_qty' => 'decimal:18',
            'reserved_qty' => 'decimal:18',
            'sold_qty' => 'decimal:18',
            'min_fiat_amount' => 'decimal:8',
            'max_fiat_amount' => 'decimal:8',
            'fulfil_minutes' => 'integer',
            'require_verified_buyer' => 'boolean',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (P2pAd $ad): void {
            $assetNetwork = $ad->assetNetwork;

            if (! $assetNetwork
                || $assetNetwork->p2p_asset_id !== $ad->p2p_asset_id
                || $assetNetwork->p2p_network_id !== $ad->p2p_network_id) {
                throw new InvalidArgumentException('The asset network must match the ad asset and network.');
            }

            $price = P2pAmount::decimal($ad->price);
            $total = P2pAmount::decimal($ad->total_qty);
            $reserved = P2pAmount::decimal($ad->reserved_qty);
            $sold = P2pAmount::decimal($ad->sold_qty);
            $minimumFiat = P2pAmount::decimal($ad->min_fiat_amount);
            $maximumFiat = P2pAmount::decimal($ad->max_fiat_amount);

            if ($price->isZero()
                || $total->isNegative()
                || $reserved->isNegative()
                || $sold->isNegative()
                || $reserved->plus($sold)->isGreaterThan($total)
                || $minimumFiat->isZero()
                || $maximumFiat->isLessThan($minimumFiat)) {
                throw new InvalidArgumentException('Invalid P2P ad quantity or fiat limits.');
            }
        });
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(P2pAsset::class, 'p2p_asset_id');
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(P2pNetwork::class, 'p2p_network_id');
    }

    public function assetNetwork(): BelongsTo
    {
        return $this->belongsTo(P2pAssetNetwork::class, 'p2p_asset_network_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(P2pMerchant::class, 'user_id', 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(P2pOrder::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', P2pAdStatus::Active);
    }

    public function availableQty(): string
    {
        return (string) P2pAmount::decimal($this->total_qty)
            ->minus(P2pAmount::decimal($this->reserved_qty))
            ->minus(P2pAmount::decimal($this->sold_qty));
    }
}
