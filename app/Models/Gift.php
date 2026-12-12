<?php

namespace App\Models;

use App\Enums\GiftDeliveryFeePer;
use App\Support\Marketplace\MoneyFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Gift extends Model
{
    use SoftDeletes;

    public const BADGES = ['new', 'best_seller', 'limited'];

    protected $fillable = [
        'gift_category_id', 'name', 'slug', 'sku', 'short_description', 'description', 'image_path',
        'currency_code', 'price_minor', 'compare_at_minor', 'badge', 'is_active', 'is_featured',
        'stock_quantity', 'max_per_order',
        'delivery_fee_minor', 'delivery_fee_per', 'free_delivery_over_minor',
        'delivery_min_days', 'delivery_max_days', 'delivery_countries', 'delivery_notes',
        'sold_count', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'compare_at_minor' => 'integer',
            'delivery_fee_minor' => 'integer',
            'free_delivery_over_minor' => 'integer',
            'stock_quantity' => 'integer',
            'max_per_order' => 'integer',
            'delivery_min_days' => 'integer',
            'delivery_max_days' => 'integer',
            'sold_count' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'delivery_fee_per' => GiftDeliveryFeePer::class,
            'delivery_countries' => 'array',
        ];
    }

    /* ─────────── Relations ─────────── */

    public function category(): BelongsTo
    {
        return $this->belongsTo(GiftCategory::class, 'gift_category_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function images(): HasMany
    {
        return $this->hasMany(GiftImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(GiftOptionGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function deliveries(): HasManyThrough
    {
        return $this->hasManyThrough(GiftDelivery::class, OrderItem::class, 'gift_id', 'order_item_id', 'id', 'id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ProviderServiceMapping::class)->where('capability', 'gift');
    }

    /* ─────────── Scopes ─────────── */

    /** Active and in stock (stock_quantity null = unlimited). */
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn (Builder $w) => $w->whereNull('stock_quantity')->orWhere('stock_quantity', '>', 0));
    }

    /** What customers may see and buy: available, and in an active category. */
    public function scopePurchasable(Builder $q): Builder
    {
        return $q->available()->whereHas('category', fn (Builder $c) => $c->where('is_active', true));
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $q->where(fn (Builder $w) => $w
            ->where('name', 'like', $like)
            ->orWhere('short_description', 'like', $like)
            ->orWhere('sku', 'like', $like));
    }

    /* ─────────── Helpers ─────────── */

    public function hasDiscount(): bool
    {
        return $this->compare_at_minor !== null && $this->compare_at_minor > $this->price_minor;
    }

    public function priceMoney(): string
    {
        return MoneyFormatter::format($this->decimalFromMinor((int) $this->price_minor), $this->currency_code);
    }

    public function compareAtMoney(): ?string
    {
        return $this->compare_at_minor !== null
            ? MoneyFormatter::format($this->decimalFromMinor((int) $this->compare_at_minor), $this->currency_code)
            : null;
    }

    public function deliveryFeeMoney(): string
    {
        return MoneyFormatter::format($this->decimalFromMinor((int) $this->delivery_fee_minor), $this->currency_code);
    }

    public function decimalFromMinor(int $minor): string
    {
        $decimals = MoneyFormatter::currency($this->currency_code)->decimals;
        $digits = ltrim((string) $minor, '-');
        $sign = $minor < 0 ? '-' : '';

        if ($decimals === 0) {
            return $sign.$digits;
        }

        $digits = str_pad($digits, $decimals + 1, '0', STR_PAD_LEFT);

        return $sign.substr($digits, 0, -$decimals).'.'.substr($digits, -$decimals);
    }

    /** Whole-number percentage, only when the "was" price is genuinely higher. */
    public function discountPercent(): ?int
    {
        return $this->hasDiscount()
            ? intdiv(($this->compare_at_minor - $this->price_minor) * 100, $this->compare_at_minor)
            : null;
    }

    public function deliversTo(string $iso2): bool
    {
        $list = $this->delivery_countries;

        return empty($list) || in_array(strtoupper($iso2), array_map('strtoupper', $list), true);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** @return list<string> main image first, then the gallery */
    public function imageUrls(): array
    {
        $urls = [];
        if ($main = $this->imageUrl()) {
            $urls[] = $main;
        }
        foreach ($this->images as $image) {
            $urls[] = $image->url();
        }

        return array_values(array_unique($urls));
    }

    public function deliveryRangeLabel(): string
    {
        return $this->delivery_min_days === $this->delivery_max_days
            ? trans_choice(':n day|:n days', $this->delivery_min_days, ['n' => $this->delivery_min_days])
            : __(':min–:max days', ['min' => $this->delivery_min_days, 'max' => $this->delivery_max_days]);
    }

    /** Small stock warning, or null when there is plenty / unlimited. */
    public function lowStock(): ?int
    {
        return ($this->stock_quantity !== null && $this->stock_quantity > 0 && $this->stock_quantity <= 5)
            ? $this->stock_quantity
            : null;
    }
}
