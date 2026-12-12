<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PremiumDurationUnit;
use App\Enums\PremiumFulfillmentMethod;
use App\Models\Currency;
use App\Models\PremiumCategory;
use App\Models\PremiumPlan;
use App\Models\PremiumService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PremiumCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{currency?: string, publish?: bool, categories: list<array<string, mixed>>} $data */
        $data = require database_path('seeders/data/premium.php');
        $currencyCode = strtoupper((string) ($data['currency'] ?? 'USD'));

        $this->call(CurrencySeeder::class);
        $currency = Currency::query()->where('code', $currencyCode)->first();

        if ($currency === null) {
            throw new InvalidArgumentException("Premium catalogue currency [{$currencyCode}] is not seeded.");
        }

        $publish = (bool) ($data['publish'] ?? false);
        $decimalPlaces = (int) $currency->decimal_places;

        DB::transaction(function () use ($data, $currencyCode, $decimalPlaces, $publish): void {
            foreach ($data['categories'] as $categoryIndex => $categoryData) {
                $category = PremiumCategory::query()->updateOrCreate(
                    ['slug' => $categoryData['slug']],
                    [
                        'name' => $categoryData['name'],
                        'media_type' => isset($categoryData['icon']) ? 'icon' : 'none',
                        'icon' => $categoryData['icon'] ?? null,
                        'description' => $categoryData['description'] ?? null,
                        'is_active' => true,
                        'sort_order' => ($categoryIndex + 1) * 10,
                    ],
                );

                foreach ($categoryData['services'] as $serviceIndex => $serviceData) {
                    $this->seedService(
                        $category,
                        $serviceData,
                        $currencyCode,
                        $decimalPlaces,
                        $publish,
                        ($serviceIndex + 1) * 10,
                    );
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $serviceData
     */
    private function seedService(
        PremiumCategory $category,
        array $serviceData,
        string $currencyCode,
        int $decimalPlaces,
        bool $publish,
        int $sortOrder,
    ): void {
        $serviceMethod = PremiumFulfillmentMethod::from(
            (string) ($serviceData['method'] ?? PremiumFulfillmentMethod::ManualFulfillment->value),
        );
        $media = $this->serviceMedia($serviceData);

        $service = PremiumService::withTrashed()->updateOrCreate(
            ['code' => $serviceData['code']],
            [
                'premium_category_id' => $category->getKey(),
                'name' => $serviceData['name'],
                'slug' => Str::slug($serviceData['name']),
                'short_description' => $serviceData['short'] ?? null,
                'description' => $serviceData['description'] ?? null,
                'media_type' => $media['media_type'],
                'image' => $media['image'],
                'image_alt' => $media['image_alt'],
                'icon' => $media['icon'],
                'glyph' => $media['glyph'],
                'color' => $serviceData['color'] ?? null,
                'supported_identifier_types' => $serviceData['identifiers'] ?? null,
                'eligibility_rules' => $serviceData['eligibility'] ?? null,
                'restrictions' => $serviceData['restrictions'] ?? null,
                'activation_guide' => $serviceData['guide'] ?? null,
                'fulfillment_method' => $serviceMethod->value,
                'is_active' => $publish && ($serviceData['active'] ?? true),
                'is_featured' => $serviceData['featured'] ?? false,
                'sort_order' => $sortOrder,
                'meta_title' => $serviceData['name'].' subscription',
                'meta_description' => $serviceData['short'] ?? null,
                'deleted_at' => null,
            ],
        );

        foreach ($serviceData['plans'] as $planIndex => $planData) {
            [$durationValue, $durationUnit] = $planData['duration'];
            $duration = PremiumDurationUnit::from($durationUnit);
            $planMethod = isset($planData['method'])
                ? PremiumFulfillmentMethod::from($planData['method'])->value
                : null;
            $price = $this->decimal($planData['price'], $decimalPlaces);

            PremiumPlan::withTrashed()->updateOrCreate(
                [
                    'premium_service_id' => $service->getKey(),
                    'code' => $planData['code'],
                ],
                [
                    'name' => $planData['name'] ?? ($serviceData['name'].' · '.$duration->label($durationValue)),
                    'slug' => Str::slug($serviceData['name'].'-'.$planData['code']),
                    'description' => $planData['description'] ?? null,
                    'duration_value' => $durationValue,
                    'duration_unit' => $duration->value,
                    'duration_label' => $planData['label'] ?? $duration->label($durationValue),
                    'currency_code' => $currencyCode,
                    'price' => $price,
                    'original_price' => isset($planData['was']) ? $this->decimal($planData['was'], $decimalPlaces) : null,
                    'service_fee' => $this->decimal($planData['fee'] ?? '0', $decimalPlaces),
                    'fulfillment_method' => $planMethod,
                    'recipient_fields' => $planData['fields'],
                    'supported_regions' => $planData['regions'] ?? null,
                    'eligibility_rules' => $planData['eligibility'] ?? null,
                    'instructions' => $planData['instructions'] ?? null,
                    'estimated_fulfillment_minutes' => $planData['minutes'] ?? null,
                    'max_quantity' => $planData['max'] ?? 1,
                    'is_active' => $publish && ($planData['active'] ?? true),
                    'is_featured' => $planData['featured'] ?? false,
                    'sort_order' => ($planIndex + 1) * 10,
                    'deleted_at' => null,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $serviceData
     * @return array{media_type: string, image: ?string, image_alt: ?string, icon: ?string, glyph: ?string}
     */
    private function serviceMedia(array $serviceData): array
    {
        $image = is_string($serviceData['image'] ?? null) ? trim($serviceData['image']) : '';
        $hasImage = $image !== '' && Storage::disk('public')->exists($image);

        return [
            'media_type' => $hasImage ? 'image' : (! empty($serviceData['icon']) ? 'icon' : (! empty($serviceData['glyph']) ? 'glyph' : 'none')),
            'image' => $image !== '' ? $image : null,
            'image_alt' => $image !== '' ? ($serviceData['image_alt'] ?? $serviceData['name'].' logo') : null,
            'icon' => $serviceData['icon'] ?? null,
            'glyph' => $serviceData['glyph'] ?? null,
        ];
    }

    private function decimal(string|int|float $amount, int $decimalPlaces): string
    {
        $value = trim((string) $amount);

        if ($decimalPlaces < 0 || $decimalPlaces > 8) {
            throw new InvalidArgumentException('Premium catalogue currency precision must be between zero and eight decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        if (! preg_match('/^\d+$/D', $whole) || ! preg_match('/^\d*$/D', $fraction) || strlen($fraction) > $decimalPlaces) {
            throw new InvalidArgumentException("Premium catalogue amounts must use at most {$decimalPlaces} decimal places.");
        }

        return $decimalPlaces === 0
            ? $whole
            : $whole.'.'.str_pad($fraction, $decimalPlaces, '0');
    }
}
