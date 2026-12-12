<?php

namespace App\Models;

use App\Enums\PremiumFulfillmentMethod;
use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PremiumService extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'supported_identifier_types' => 'array',
            'eligibility_rules' => 'array',
            'activation_guide' => 'array',
            'fulfillment_method' => PremiumFulfillmentMethod::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PremiumCategory::class, 'premium_category_id');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(PremiumPlan::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePurchasable(Builder $query): Builder
    {
        $manualMethods = [
            PremiumFulfillmentMethod::ManualFulfillment->value,
            PremiumFulfillmentMethod::CustomerAssisted->value,
        ];
        $allowedAdapters = array_values(array_filter(
            (array) config('providers.allowed_adapters', []),
            fn (mixed $adapter): bool => is_string($adapter) && class_exists($adapter),
        ));

        return $query->where('is_active', true)
            ->where(fn (Builder $services) => $services->whereNull('premium_category_id')
                ->orWhereHas('category', fn (Builder $category) => $category->where('is_active', true)))
            ->whereHas('plans', fn (Builder $plans) => $plans->where('is_active', true)
                ->where(function (Builder $availability) use ($manualMethods, $allowedAdapters): void {
                    $availability->whereIn('fulfillment_method', $manualMethods)
                        ->orWhere(fn (Builder $inherited) => $inherited
                            ->whereNull('premium_plans.fulfillment_method')
                            ->whereIn('premium_services.fulfillment_method', $manualMethods))
                        ->orWhereHas('providerMappings', fn (Builder $links) => $links
                            ->where('is_active', true)
                            ->where('capability', 'premium_subscription')
                            ->where('policy_status', 'approved')
                            ->where('test_status', 'passed')
                            ->whereHas('provider', fn (Builder $provider) => $provider
                                ->where('is_enabled', true)
                                ->where('in_maintenance', false)
                                ->whereIn('health_status', ['healthy', 'degraded', 'unknown'])
                                ->whereIn('adapter_class', $allowedAdapters ?: ['__none__'])));
                }));
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn (Builder $services) => $services
            ->where('name', 'like', $like)
            ->orWhere('short_description', 'like', $like)
            ->orWhere('code', 'like', $like));
    }

    public function method(): PremiumFulfillmentMethod
    {
        $method = $this->getAttributes()['fulfillment_method'] ?? null;

        return PremiumFulfillmentMethod::tryFrom((string) $method) ?? PremiumFulfillmentMethod::ManualFulfillment;
    }

    /**
     * @return array{type: string, url: ?string, icon: ?string, glyph: ?string, color: ?string, alt: ?string}
     */
    public function displayMedia(): array
    {
        $display = $this->display;
        $imagePath = trim((string) $this->image);
        $relativeImagePath = ltrim($imagePath, '/');

        if (str_starts_with($relativeImagePath, 'storage/')) {
            $relativeImagePath = substr($relativeImagePath, strlen('storage/'));
        }

        $isRemoteImage = preg_match('#^https?://#i', $imagePath) === 1;
        $hasImage = $isRemoteImage || (
            $relativeImagePath !== ''
            && ! str_contains($relativeImagePath, '..')
            && ! str_contains($relativeImagePath, '\\')
            && ! str_contains($relativeImagePath, "\0")
            && Storage::disk('public')->exists($relativeImagePath)
        );

        if ($hasImage && $display['url'] !== null) {
            $display['type'] = 'image';

            return $display;
        }

        $display['url'] = null;

        if ($display['type'] === 'image') {
            $display['type'] = $this->icon ? 'icon' : ($this->glyph ? 'glyph' : 'none');
        }

        return $display;
    }
}
