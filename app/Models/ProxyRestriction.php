<?php

namespace App\Models;

use App\Enums\ProxyRestrictionType;
use App\Enums\ProxyType;
use App\Models\Concerns\Activatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ProxyRestriction extends Model
{
    use Activatable;

    protected $fillable = [
        'proxy_type',
        'country_id',
        'restriction_type',
        'reason',
        'is_active',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'proxy_type' => ProxyType::class,
            'restriction_type' => ProxyRestrictionType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $restriction): void {
            if ($restriction->proxy_type === null && $restriction->country_id === null) {
                throw new LogicException('A proxy restriction needs a proxy type, a country, or both.');
            }
        });
    }

    /** Active restrictions that apply to this proxy type in this country (null country = worldwide product). */
    public function scopeApplicableTo(Builder $query, ProxyType $type, ?int $countryId): Builder
    {
        $query
            ->active()
            ->where(fn (Builder $q) => $q->whereNull('proxy_type')->orWhere('proxy_type', $type->value));

        return $countryId === null
            ? $query->whereNull('country_id')
            : $query->where(fn (Builder $q) => $q->whereNull('country_id')->orWhere('country_id', $countryId));
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }
}