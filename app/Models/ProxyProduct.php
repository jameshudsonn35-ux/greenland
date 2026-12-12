<?php

namespace App\Models;

use App\Enums\ProxyOfferReviewStatus;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyRotationMode;
use App\Enums\ProxyType;
use App\Enums\ServiceType;
use App\Models\Concerns\Activatable;
use App\Services\Providers\Proxies\ProxyApiConfig;
use App\Services\Providers\Proxies\ProxyApiSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use LogicException;

class ProxyProduct extends Model
{
    use Activatable;

    protected $attributes = [
        'rotation_mode' => 'rotating',
        'review_status' => 'draft',
        'is_active' => false,
        'is_visible' => false,
    ];

    protected $fillable = [
        'provider_id',
        'provider_api',
        'provider_sku',
        'name',
        'description',
        'acceptable_use',
        'proxy_type',
        'pricing_model',
        'rotation_mode',
        'country_id',
        'region',
        'city',
        'sticky_session_minutes',
        'traffic_quota_bytes',
        'protocols',
        'auth_methods',
        'min_quantity',
        'max_quantity',
        'quantity_step',
        'bytes_per_gb',
        'term_days',
        'concurrency_limit',
        'provider_cost',
        'provider_currency',
        'sell_price',
        'sell_currency',
        'stock_count',
        'stock_synced_at',
        'requires_kyc',
        'priority',
        'sort_order',
        'review_status',
        'resale_confirmed_at',
        'resale_reference',
        'last_tested_at',
        'is_active',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'proxy_type' => ProxyType::class,
            'pricing_model' => ProxyPricingModel::class,
            'rotation_mode' => ProxyRotationMode::class,
            'review_status' => ProxyOfferReviewStatus::class,
            'protocols' => 'array',
            'auth_methods' => 'array',
            // decimal casts return strings, so no float rounding ever touches money
            'min_quantity' => 'decimal:3',
            'max_quantity' => 'decimal:3',
            'quantity_step' => 'decimal:3',
            'provider_cost' => 'decimal:6',
            'sell_price' => 'decimal:6',
            'bytes_per_gb' => 'integer',
            'traffic_quota_bytes' => 'integer',
            'term_days' => 'integer',
            'sticky_session_minutes' => 'integer',
            'concurrency_limit' => 'integer',
            'stock_count' => 'integer',
            'priority' => 'integer',
            'sort_order' => 'integer',
            'requires_kyc' => 'boolean',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'stock_synced_at' => 'datetime',
            'resale_confirmed_at' => 'datetime',
            'last_tested_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $product): void {
            if ($product->review_status !== ProxyOfferReviewStatus::Draft) {
                throw new LogicException('A proxy product must enter the review process as a draft.');
            }
        });

        static::updating(function (self $product): void {
            if ($product->isDirty('review_status')) {
                $current = ProxyOfferReviewStatus::from($product->getRawOriginal('review_status'));

                if (! $current->canTransitionTo($product->review_status)) {
                    throw new LogicException('The proxy product review status transition is not allowed.');
                }
            }
        });

        static::saving(function (self $product): void {
            // The table may only name an API that exists in config/proxies.php.
            if (! $product->exists || $product->isDirty(['provider_api', 'provider_id'])) {
                $apiConfig = app(ProxyApiConfig::class);

                if (! $apiConfig->has((string) $product->provider_api)) {
                    throw new LogicException("Unknown proxy provider API \"{$product->provider_api}\". Add it to config/proxies.php.");
                }

                if ($product->provider()->value('slug') !== $apiConfig->get($product->provider_api)->providerSlug) {
                    throw new LogicException('The proxy provider API must belong to the selected provider.');
                }
            }

            // Blueprint gate: no approval without written resale confirmation.
            if ($product->review_status === ProxyOfferReviewStatus::Approved
                && ($product->resale_confirmed_at === null || blank($product->resale_reference))) {
                throw new LogicException('A proxy product cannot be approved before resale permission is confirmed in writing.');
            }
        });
    }

    /** Only reviewed, enabled, in-stock products may be shown or sold. */
    public function scopeSellable(Builder $query): Builder
    {
        $usableProviderApis = app(ProxyApiConfig::class)->usableApis();

        return $query
            ->whereIn('provider_api', array_keys($usableProviderApis))
            ->where(function (Builder $apiQuery) use ($usableProviderApis): void {
                foreach ($usableProviderApis as $apiKey => $settings) {
                    $apiQuery->orWhere(fn (Builder $product): Builder => $product
                        ->where('provider_api', $apiKey)
                        ->whereHas('provider', fn (Builder $provider): Builder => $provider
                            ->where('slug', $settings->providerSlug)
                            ->whereHas('accounts', fn (Builder $account): Builder => $account
                                ->where('environment', $settings->accountEnvironment)
                                ->where('status', 'valid'))));
                }
            })
            ->where('is_active', true)
            ->where('is_visible', true)
            ->where('review_status', ProxyOfferReviewStatus::Approved->value)
            ->whereNotNull('resale_confirmed_at')
            ->whereNotNull('resale_reference')
            ->where(function (Builder $q) {
                $q->whereNull('stock_count')->orWhere('stock_count', '>', 0);
            })
            ->whereHas('provider', fn (Builder $provider): Builder => $provider
                ->where('is_enabled', true)
                ->where('in_maintenance', false)
                ->whereNotNull('commercial_approved_at')
                ->whereIn('health_status', ['healthy', 'degraded', 'unknown'])
                ->whereHas('capabilities', function (Builder $capability): void {
                    $capability->where('capability', ServiceType::Proxy->value)
                        ->where('is_enabled', true)
                        ->where(function (Builder $country): void {
                            $country->where('country_code', '*')
                                ->orWhereIn('country_code', function (QueryBuilder $countries): void {
                                    $countries->select('countries.iso2')
                                        ->from('countries')
                                        ->whereColumn('countries.id', 'proxy_products.country_id');
                                });
                        });
                }));
    }

    public function isSellable(): bool
    {
        $providerApi = app(ProxyApiConfig::class)->usableApis()[$this->provider_api] ?? null;

        return $providerApi?->isUsable() === true
            && $this->provider()->where('slug', $providerApi->providerSlug)->exists()
            && $this->is_active
            && $this->is_visible
            && $this->review_status?->isSellable()
            && $this->resale_confirmed_at !== null
            && filled($this->resale_reference)
            && ($this->stock_count === null || $this->stock_count > 0)
            && $this->hasSellableProvider($providerApi->providerSlug, $providerApi->accountEnvironment);
    }

    /** Settings for this product's provider API (secrets stay inside the settings object). */
    public function apiSettings(): ProxyApiSettings
    {
        return app(ProxyApiConfig::class)->get($this->provider_api);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function priceSnapshots(): HasMany
    {
        return $this->hasMany(ProxyProductPriceSnapshot::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ProxyOrder::class);
    }

    private function hasSellableProvider(string $providerSlug, string $accountEnvironment): bool
    {
        $countryCode = $this->country_id === null ? null : $this->country()->value('iso2');

        return $this->provider()
            ->where('slug', $providerSlug)
            ->where('is_enabled', true)
            ->where('in_maintenance', false)
            ->whereNotNull('commercial_approved_at')
            ->whereIn('health_status', ['healthy', 'degraded', 'unknown'])
            ->whereHas('accounts', fn (Builder $account): Builder => $account
                ->where('environment', $accountEnvironment)
                ->where('status', 'valid'))
            ->whereHas('capabilities', function (Builder $capability) use ($countryCode): void {
                $capability->where('capability', ServiceType::Proxy->value)
                    ->where('is_enabled', true)
                    ->where(function (Builder $country) use ($countryCode): void {
                        $country->where('country_code', '*');

                        if ($countryCode !== null) {
                            $country->orWhere('country_code', $countryCode);
                        }
                    });
            })
            ->exists();
    }
}
