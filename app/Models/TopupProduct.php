<?php

namespace App\Models;

use App\Enums\TopupDenominationType;
use App\Enums\TopupProductReviewStatus;
use App\Enums\TopupProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use LogicException;

class TopupProduct extends Model
{
    protected $attributes = [
        'denomination_type' => 'fixed',
        'review_status' => 'draft',
        'is_active' => false,
        'is_visible' => false,
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => TopupProductType::class,
            'denomination_type' => TopupDenominationType::class,
            'review_status' => TopupProductReviewStatus::class,
            'receive_min' => 'decimal:8',
            'receive_max' => 'decimal:8',
            'provider_cost_fixed' => 'decimal:8',
            'provider_cost_rate' => 'decimal:12',
            'markup_percent' => 'decimal:2',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'last_synced_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $product): void {
            if ($product->isDirty('review_status')) {
                $current = TopupProductReviewStatus::from($product->getRawOriginal('review_status'));

                if (! $current->canTransitionTo($product->review_status)) {
                    throw new LogicException('The top-up product review status transition is not allowed.');
                }
            }
        });
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('is_visible', true)
            ->where('review_status', TopupProductReviewStatus::Approved->value)
            ->whereNotNull('topup_operator_id')
            ->where(function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('type', TopupProductType::Airtime->value)
                        ->whereHas('providerOperator', fn (Builder $operator): Builder => $operator->where('supports_airtime', true));
                })->orWhere(function (Builder $query): void {
                    $query->where('type', TopupProductType::Data->value)
                        ->whereHas('providerOperator', fn (Builder $operator): Builder => $operator->where('supports_data', true));
                });
            })
            ->whereHas('providerOperator', function (Builder $operator): void {
                $operator->where('is_active', true)
                    ->whereColumn('topup_provider_operators.topup_operator_id', 'topup_products.topup_operator_id')
                    ->whereHas('provider', fn (Builder $provider): Builder => $provider
                        ->where('is_enabled', true)
                        ->where('in_maintenance', false)
                        ->whereIn('health_status', ['healthy', 'degraded', 'unknown'])
                        ->whereHas('topupProviderAccounts', fn (Builder $account): Builder => $account
                            ->where('topup_provider_accounts.is_active', true)
                            ->whereHas('providerAccount', fn (Builder $providerAccount): Builder => $providerAccount
                                ->where('status', 'valid'))))
                    ->whereHas('provider.capabilities', function (Builder $capability): void {
                        $capability->where('capability', 'topup')
                            ->where('is_enabled', true)
                            ->where(function (Builder $country): void {
                                $country->where('country_code', '*')
                                    ->orWhereIn('country_code', function (QueryBuilder $countries): void {
                                        $countries->select('countries.iso2')
                                            ->from('topup_operators')
                                            ->join('countries', 'countries.id', '=', 'topup_operators.country_id')
                                            ->whereColumn('topup_operators.id', 'topup_products.topup_operator_id');
                                    });
                            });
                    })
                    ->whereHas('operator.country', fn (Builder $country): Builder => $country
                        ->where('supports_topups', true)
                        ->where('is_active', true)
                        ->where('allow_checkout', true)
                        ->where('risk_level', '!=', 'blocked'));
            });
    }

    public function isSellable(): bool
    {
        if (! $this->is_active
            || ! $this->is_visible
            || ! $this->review_status?->isSellable()
            || $this->topup_operator_id === null) {
            return false;
        }

        $providerOperator = $this->providerOperator;
        $operator = $providerOperator?->operator;
        $provider = $providerOperator?->provider;
        $country = $operator?->country;

        if ($providerOperator === null
            || ! $providerOperator->is_active
            || $providerOperator->topup_operator_id !== $this->topup_operator_id
            || ! $operator?->is_active
            || ! $provider?->isUsable()
            || $country === null
            || ! $country->supportsTopups()) {
            return false;
        }

        $supportsType = $this->type === TopupProductType::Airtime
            ? $providerOperator->supports_airtime
            : $providerOperator->supports_data;
        $hasTopupCapability = $provider->capabilities()
            ->where('capability', 'topup')
            ->where('is_enabled', true)
            ->whereIn('country_code', ['*', $country->iso2])
            ->exists();
        $hasValidAccount = $provider->topupProviderAccounts()
            ->where('topup_provider_accounts.is_active', true)
            ->whereHas('providerAccount', fn (Builder $account): Builder => $account->where('status', 'valid'))
            ->exists();

        return $supportsType && $hasTopupCapability && $hasValidAccount;
    }

    public function providerOperator(): BelongsTo
    {
        return $this->belongsTo(TopupProviderOperator::class, 'topup_provider_operator_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TopupOperator::class, 'topup_operator_id');
    }
}
