<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'languages' => 'array', 'timezones' => 'array', 'translations' => 'array', 'borders' => 'array',
            'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'area_km2' => 'decimal:2',
            'independent' => 'boolean', 'un_member' => 'boolean',
            'is_active' => 'boolean', 'allow_registration' => 'boolean', 'allow_selling' => 'boolean',
            'allow_checkout' => 'boolean', 'allow_deposits' => 'boolean', 'allow_withdrawals' => 'boolean',
            'supports_topups' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('risk_level', '!=', 'blocked');
    }

    /** $capability: registration | selling | checkout | deposits | withdrawals */
    public function allows(string $capability): bool
    {
        return $this->is_active
            && $this->risk_level !== 'blocked'
            && (bool) $this->getAttribute('allow_'.$capability);
    }

    public function states(): HasMany
    {
        return $this->hasMany(State::class)->orderBy('name');
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class)->orderBy('name');
    }

    public function numberProviderCountries(): HasMany
    {
        return $this->hasMany(NumberProviderCountry::class);
    }

    public function numberOffers(): HasMany
    {
        return $this->hasMany(NumberOffer::class);
    }

    public function numberRestrictions(): HasMany
    {
        return $this->hasMany(NumberRestriction::class);
    }

    public function topupOperators(): HasMany
    {
        return $this->hasMany(TopupOperator::class);
    }

    public function topupOrders(): HasMany
    {
        return $this->hasMany(TopupOrder::class);
    }

    /** @return HasMany<BillProduct, $this> */
    public function billProducts(): HasMany
    {
        return $this->hasMany(BillProduct::class);
    }

    public function billOrders(): HasMany
    {
        return $this->hasMany(BillOrder::class);
    }

    public function supportsTopups(): bool
    {
        return $this->supports_topups && $this->allows('checkout');
    }
}
