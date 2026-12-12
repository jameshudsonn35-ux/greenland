<?php

namespace App\Models;

use App\Support\Marketplace\MarketplaceMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:8', 'line_total' => 'decimal:8', 'supplier_cost' => 'decimal:8', 'options' => 'array'];
    }

    /**
     * @return array{type: string, url: ?string, icon: ?string, glyph: ?string}
     */
    public function displayMedia(): array
    {
        $imageSnapshot = trim((string) $this->image_snapshot);
        $isRemoteImage = preg_match('#^https://#i', $imageSnapshot) === 1;
        $imagePath = ltrim($imageSnapshot, '/');

        if (str_starts_with($imagePath, 'public/')) {
            $imagePath = substr($imagePath, strlen('public/'));
        }

        if (str_starts_with($imagePath, 'storage/')) {
            $imagePath = substr($imagePath, strlen('storage/'));
        }

        $imageUrl = MarketplaceMedia::url($isRemoteImage ? $imageSnapshot : $imagePath);
        $hasImage = $imageUrl !== null && (
            $isRemoteImage
            || ($imagePath !== '' && Storage::disk((string) config('marketplace.disk', 'public'))->exists($imagePath))
        );

        return [
            'type' => $hasImage ? 'image' : ($this->icon_snapshot ? 'icon' : ($this->glyph_snapshot ? 'glyph' : 'none')),
            'url' => $hasImage ? $imageUrl : null,
            'icon' => $this->icon_snapshot,
            'glyph' => $this->glyph_snapshot,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ProviderServiceMapping::class, 'provider_service_mapping_id');
    }

    public function providerAttempts(): HasMany
    {
        return $this->hasMany(ProviderOrderAttempt::class);
    }

    public function numberActivations(): HasMany
    {
        return $this->hasMany(NumberActivation::class);
    }

    public function numberRentals(): HasMany
    {
        return $this->hasMany(NumberRental::class);
    }

    public function giftDelivery(): HasOne
    {
        return $this->hasOne(GiftDelivery::class);
    }

    public function premiumOrder(): HasOne
    {
        return $this->hasOne(PremiumOrder::class);
    }

    public function giftCardOrder(): HasOne
    {
        return $this->hasOne(GiftCardOrder::class);
    }

    public function topupOrder(): HasOne
    {
        return $this->hasOne(TopupOrder::class);
    }

    public function billOrder(): HasOne
    {
        return $this->hasOne(BillOrder::class);
    }

    public function proxyOrder(): HasOne
    {
        return $this->hasOne(ProxyOrder::class);
    }

    public function freelanceProject(): HasOne
    {
        return $this->hasOne(FreelanceProject::class);
    }

    public function p2pOrder(): HasOne
    {
        return $this->hasOne(P2pOrder::class);
    }

    public function websiteProject(): HasOne
    {
        return $this->hasOne(WebsiteProject::class);
    }

    /** @return HasOne<DomainOrder, $this> */
    public function domainOrder(): HasOne
    {
        return $this->hasOne(DomainOrder::class);
    }

    /** @return HasMany<OrderTaxLine, $this> */
    public function taxLines(): HasMany
    {
        return $this->hasMany(OrderTaxLine::class);
    }
}
