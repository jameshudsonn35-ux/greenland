<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NumberRestrictionType;
use App\Models\Concerns\Activatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NumberRestriction extends Model
{
    use Activatable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'restriction_type' => NumberRestrictionType::class,
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeEffective(Builder $query): Builder
    {
        return $query
            ->active()
            ->where('starts_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function scopeApplicableTo(Builder $query, NumberService $service, Country $country): Builder
    {
        return $query->where(function (Builder $query) use ($service, $country): void {
            $query->where(function (Builder $query): void {
                $query->whereNull('number_service_id')->whereNull('country_id');
            })->orWhere(function (Builder $query) use ($country): void {
                $query->whereNull('number_service_id')->where('country_id', $country->getKey());
            })->orWhere(function (Builder $query) use ($service): void {
                $query->where('number_service_id', $service->getKey())->whereNull('country_id');
            })->orWhere(function (Builder $query) use ($service, $country): void {
                $query->where('number_service_id', $service->getKey())
                    ->where('country_id', $country->getKey());
            });
        });
    }

    public function numberService(): BelongsTo
    {
        return $this->belongsTo(NumberService::class);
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
