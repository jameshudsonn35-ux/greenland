<?php

namespace App\Models;

use App\Enums\BillAmountType;
use App\Enums\BillPaymentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @property BillPaymentType $service
 * @property BillAmountType $amount_type
 * @property string $currency_code
 * @property string|null $provider_cost_currency
 * @property string|null $provider_data_hash
 * @property string|null $fixed_amount
 * @property string|null $minimum_amount
 * @property string|null $maximum_amount
 * @property string|null $provider_cost_fixed
 * @property string|null $provider_cost_rate
 * @property string|null $markup_percent
 * @property string|null $service_fee_fixed
 * @property string|null $service_fee_percent
 * @property bool $is_active
 * @property bool $is_visible
 * @property array<string, mixed>|null $customer_fields
 */
class BillProduct extends Model
{
    protected $attributes = [
        'amount_type' => 'fixed',
        'is_active' => false,
        'is_visible' => false,
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'service' => BillPaymentType::class,
            'amount_type' => BillAmountType::class,
            'fixed_amount' => 'decimal:8',
            'minimum_amount' => 'decimal:8',
            'maximum_amount' => 'decimal:8',
            'provider_cost_fixed' => 'decimal:8',
            'provider_cost_rate' => 'decimal:12',
            'markup_percent' => 'decimal:2',
            'service_fee_fixed' => 'decimal:8',
            'service_fee_percent' => 'decimal:2',
            'customer_fields' => 'array',
            'requires_validation' => 'boolean',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'last_synced_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    /** @param Builder<BillProduct> $query
     * @return Builder<BillProduct>
     */
    public function scopeSellable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('is_visible', true)
            ->where(function (Builder $pricing): void {
                $pricing->whereNotNull('provider_cost_fixed')
                    ->orWhereNotNull('provider_cost_rate');
            })
            ->whereHas('provider', fn (Builder $provider): Builder => $provider
                ->where('is_enabled', true)
                ->where('in_maintenance', false)
                ->whereNotNull('commercial_approved_at')
                ->whereIn('health_status', ['healthy', 'degraded', 'unknown']))
            ->whereHas('providerAccount', fn (Builder $account): Builder => $account
                ->where('status', 'valid')
                ->where('environment', config('bill-payments.provider_environment'))
                ->whereColumn('provider_accounts.provider_id', 'bill_products.provider_id'))
            ->whereHas('providerCapability', function (Builder $capability): void {
                $capability->where('is_enabled', true)
                    ->where('is_default', true)
                    ->whereColumn('provider_capabilities.provider_id', 'bill_products.provider_id')
                    ->whereColumn('provider_capabilities.capability', 'bill_products.service')
                    ->where(function (Builder $country): void {
                        $country->where('country_code', '*')
                            ->orWhereIn('country_code', function (QueryBuilder $countries): void {
                                $countries->select('countries.iso2')
                                    ->from('countries')
                                    ->whereColumn('countries.id', 'bill_products.country_id');
                            });
                    });
            })
            ->whereHas('country', fn (Builder $country): Builder => $country
                ->where('is_active', true)
                ->where('allow_checkout', true)
                ->where(fn (Builder $risk): Builder => $risk->whereNull('risk_level')->orWhere('risk_level', '!=', 'blocked')));
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    /** @return BelongsTo<ProviderCapability, $this> */
    public function providerCapability(): BelongsTo
    {
        return $this->belongsTo(ProviderCapability::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
