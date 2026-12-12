<?php

namespace App\Services\Numbers;

use App\Enums\NumberRestrictionType;
use App\Models\Country;
use App\Models\NumberRestriction;
use App\Models\NumberService;

class NumberRestrictionResolver
{
    public function resolve(NumberService $service, Country $country): ?NumberRestrictionType
    {
        if (! $service->is_active || ! $country->is_active || ! $country->allow_checkout || $country->risk_level === 'blocked') {
            return NumberRestrictionType::Blocked;
        }

        $fallback = $country->risk_level === 'high' || $service->is_restricted
            ? NumberRestrictionType::ReviewRequired
            : null;

        $restriction = NumberRestriction::query()
            ->effective()
            ->applicableTo($service, $country)
            ->get()
            ->map(fn (NumberRestriction $restriction): NumberRestrictionType => $restriction->restriction_type)
            ->sortByDesc(fn (NumberRestrictionType $type): int => $this->severity($type))
            ->first();

        if ($restriction instanceof NumberRestrictionType) {
            return $restriction;
        }

        return $fallback;
    }

    private function severity(NumberRestrictionType $type): int
    {
        return match ($type) {
            NumberRestrictionType::Blocked => 3,
            NumberRestrictionType::KycRequired => 2,
            NumberRestrictionType::ReviewRequired => 1,
        };
    }
}
