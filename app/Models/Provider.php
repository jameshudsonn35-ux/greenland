<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Provider extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'website_url',
        'docs_url',
        'adapter_class',
        'api_version',
        'health_status',
        'is_enabled',
        'in_maintenance',
        'commercial_approved_at',
        'last_success_at',
        'last_failure_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'in_maintenance' => 'boolean',
            'commercial_approved_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
        ];
    }

    /** @return HasMany<ProviderAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(ProviderAccount::class);
    }

    /** @return HasMany<PaymentGateway, $this> */
    public function paymentGateways(): HasMany
    {
        return $this->hasMany(PaymentGateway::class);
    }

    /** @return HasMany<KycVerification, $this> */
    public function kycVerifications(): HasMany
    {
        return $this->hasMany(KycVerification::class);
    }

    /** @return HasMany<ProviderCapability, $this> */
    public function capabilities(): HasMany
    {
        return $this->hasMany(ProviderCapability::class);
    }

    /** @return HasMany<ProviderHealthCheck, $this> */
    public function healthChecks(): HasMany
    {
        return $this->hasMany(ProviderHealthCheck::class);
    }

    public function numberActivations(): HasMany
    {
        return $this->hasMany(NumberActivation::class);
    }

    public function numberRentals(): HasMany
    {
        return $this->hasMany(NumberRental::class);
    }

    public function numberProviderServices(): HasMany
    {
        return $this->hasMany(NumberProviderService::class);
    }

    public function numberProviderCountries(): HasMany
    {
        return $this->hasMany(NumberProviderCountry::class);
    }

    public function numberOffers(): HasMany
    {
        return $this->hasMany(NumberOffer::class);
    }

    public function numberCatalogSyncRuns(): HasMany
    {
        return $this->hasMany(NumberCatalogSyncRun::class);
    }

    public function topupProviderOperators(): HasMany
    {
        return $this->hasMany(TopupProviderOperator::class);
    }

    public function topupProducts(): HasManyThrough
    {
        return $this->hasManyThrough(
            TopupProduct::class,
            TopupProviderOperator::class,
            'provider_id',
            'topup_provider_operator_id',
            'id',
            'id',
        );
    }

    public function topupProviderAccounts(): HasManyThrough
    {
        return $this->hasManyThrough(
            TopupProviderAccount::class,
            ProviderAccount::class,
            'provider_id',
            'provider_account_id',
            'id',
            'id',
        );
    }

    public function topupCatalogSyncRuns(): HasMany
    {
        return $this->hasMany(TopupCatalogSyncRun::class);
    }

    public function topupOrders(): HasMany
    {
        return $this->hasMany(TopupOrder::class);
    }

    public function billProducts(): HasMany
    {
        return $this->hasMany(BillProduct::class);
    }

    public function billOrders(): HasMany
    {
        return $this->hasMany(BillOrder::class);
    }

    public function giftDeliveries(): HasMany
    {
        return $this->hasMany(GiftDelivery::class);
    }

    public function premiumMappings(): HasMany
    {
        return $this->hasMany(ProviderServiceMapping::class)
            ->where('capability', 'premium_subscription');
    }

    public function premiumOrders(): HasMany
    {
        return $this->hasMany(PremiumOrder::class);
    }

    public function proxyProducts(): HasMany
    {
        return $this->hasMany(ProxyProduct::class);
    }

    public function proxyOrders(): HasMany
    {
        return $this->hasMany(ProxyOrder::class);
    }

    public function proxyCatalogSyncRuns(): HasMany
    {
        return $this->hasMany(ProxyCatalogSyncRun::class);
    }

    public function domainOrders(): HasMany
    {
        return $this->hasMany(DomainOrder::class);
    }

    public function isUsable(): bool
    {
        return $this->is_enabled
            && ! $this->in_maintenance
            && in_array($this->health_status, ['healthy', 'degraded', 'unknown'], true);
    }
}
