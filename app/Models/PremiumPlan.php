<?php

namespace App\Models;

use App\Enums\PremiumDurationUnit;
use App\Enums\PremiumFulfillmentMethod;
use App\Support\Premium\RecipientSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class PremiumPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'premium_service_id', 'name', 'code', 'slug', 'description',
        'duration_value', 'duration_unit', 'duration_label',
        'currency_code', 'price', 'original_price', 'service_fee',
        'fulfillment_method', 'recipient_fields', 'supported_regions', 'eligibility_rules', 'instructions',
        'estimated_fulfillment_minutes', 'max_quantity', 'is_active', 'is_featured', 'sort_order', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'duration_value' => 'integer',
            'duration_unit' => PremiumDurationUnit::class,
            'price' => 'decimal:8',
            'original_price' => 'decimal:8',
            'service_fee' => 'decimal:8',
            'fulfillment_method' => PremiumFulfillmentMethod::class,
            'recipient_fields' => 'array',
            'supported_regions' => 'array',
            'eligibility_rules' => 'array',
            'estimated_fulfillment_minutes' => 'integer',
            'max_quantity' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'meta' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PremiumPlan $plan): void {
            RecipientSchema::assertSafeDefinition((array) $plan->recipient_fields);

            if ($plan->is_active && ($errors = $plan->publishErrors()) !== []) {
                throw new InvalidArgumentException('Cannot activate premium plan: '.implode(' ', $errors));
            }
        });
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(PremiumService::class, 'premium_service_id')->withTrashed();
    }

    public function providerMappings(): HasMany
    {
        return $this->hasMany(ProviderServiceMapping::class)
            ->orderBy('priority')
            ->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PremiumOrder::class)->orderByDesc('created_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return list<string> */
    public function publishErrors(): array
    {
        $errors = [];
        $durationUnit = PremiumDurationUnit::tryFrom((string) ($this->getAttributes()['duration_unit'] ?? ''));
        $fulfillmentMethod = $this->getAttributes()['fulfillment_method'] ?? null;

        if (! is_numeric($this->price) || (float) $this->price <= 0) {
            $errors[] = 'A price greater than zero is required.';
        }
        if ($this->original_price !== null && (! is_numeric($this->original_price) || (float) $this->original_price <= (float) $this->price)) {
            $errors[] = 'The original price must be greater than the selling price.';
        }
        if ($this->service_fee !== null && (! is_numeric($this->service_fee) || (float) $this->service_fee < 0)) {
            $errors[] = 'The service fee cannot be negative.';
        }
        if (trim((string) $this->currency_code) === '') {
            $errors[] = 'A currency is required.';
        }
        if (($this->duration_value ?? 0) < 1) {
            $errors[] = 'The duration must be greater than zero.';
        }
        if ($durationUnit === null) {
            $errors[] = 'The duration unit must be day, week, month or year.';
        }
        if (trim((string) $this->duration_label) === '') {
            $errors[] = 'A customer-friendly duration label is required.';
        }
        if (! is_array($this->recipient_fields) || $this->recipient_fields === []) {
            $errors[] = 'At least one recipient field is required.';
        }
        if (($this->max_quantity ?? 1) < 1) {
            $errors[] = 'The maximum quantity must be at least one.';
        }
        if ($fulfillmentMethod !== null && PremiumFulfillmentMethod::tryFrom((string) $fulfillmentMethod) === null) {
            $errors[] = 'The fulfillment method is invalid.';
        }
        foreach ((array) $this->supported_regions as $region) {
            if (! is_string($region) || ! preg_match('/^[A-Za-z]{2}$/D', $region)) {
                $errors[] = 'Supported regions must use ISO 3166-1 alpha-2 codes.';

                break;
            }
        }

        return $errors;
    }

    public function effectiveMethod(): PremiumFulfillmentMethod
    {
        $method = $this->getAttributes()['fulfillment_method'] ?? null;

        if (is_string($method) && $method !== '') {
            return PremiumFulfillmentMethod::tryFrom($method) ?? PremiumFulfillmentMethod::ManualFulfillment;
        }

        return $this->service?->method() ?? PremiumFulfillmentMethod::ManualFulfillment;
    }

    public function hasViableFulfillment(): bool
    {
        if ($this->effectiveMethod()->isManual()) {
            return true;
        }

        $allowedAdapters = array_values(array_filter(
            (array) config('providers.allowed_adapters', []),
            fn (mixed $adapter): bool => is_string($adapter) && class_exists($adapter),
        ));

        if ($allowedAdapters === []) {
            return false;
        }

        return $this->providerMappings()
            ->where('is_active', true)
            ->where('capability', 'premium_subscription')
            ->where('policy_status', 'approved')
            ->where('test_status', 'passed')
            ->whereHas('provider', fn (Builder $provider): Builder => $provider
                ->whereIn('adapter_class', $allowedAdapters))
            ->with('provider')
            ->get()
            ->contains(function (ProviderServiceMapping $mapping) use ($allowedAdapters): bool {
                $provider = $mapping->provider;

                return $provider !== null
                    && $provider->isUsable()
                    && is_string($provider->adapter_class)
                    && $provider->adapter_class !== ''
                    && in_array($provider->adapter_class, $allowedAdapters, true)
                    && class_exists($provider->adapter_class);
            });
    }

    public function isPurchasable(): bool
    {
        $service = $this->service;

        return $this->is_active
            && ! $this->trashed()
            && $this->publishErrors() === []
            && $service !== null
            && $service->is_active
            && ! $service->trashed()
            && ($service->premium_category_id === null || $service->category?->is_active)
            && $this->hasViableFulfillment();
    }
}
