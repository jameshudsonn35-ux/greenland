<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GiftDeliveryFeePer;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Seed the customer-facing physical-gift catalogue.
 *
 * Run with: php artisan db:seed --class=GiftCatalogSeeder --no-interaction
 */
final class GiftCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{currency?: string, categories: list<array<string, mixed>>} $data */
        $data = require database_path('seeders/data/gifts.php');
        $currencyCode = strtoupper((string) ($data['currency'] ?? 'USD'));

        $this->call(CurrencySeeder::class);

        $currency = Currency::query()->where('code', $currencyCode)->first();

        if ($currency === null) {
            throw new InvalidArgumentException("Gift catalogue currency [{$currencyCode}] is not seeded.");
        }

        $decimalPlaces = (int) $currency->decimal_places;

        if ($decimalPlaces < 0 || $decimalPlaces > 8) {
            throw new InvalidArgumentException('Gift catalogue currency precision must be between zero and eight decimal places.');
        }

        DB::transaction(function () use ($data, $currencyCode, $decimalPlaces): void {
            foreach ($data['categories'] as $categoryIndex => $categoryData) {
                $category = GiftCategory::query()->updateOrCreate(
                    ['slug' => $categoryData['slug']],
                    [
                        'name' => $categoryData['name'],
                        'icon' => $categoryData['icon'] ?? null,
                        'description' => $categoryData['description'] ?? null,
                        'is_active' => $categoryData['active'] ?? true,
                        'is_featured' => $categoryData['featured'] ?? false,
                        'sort_order' => ($categoryIndex + 1) * 10,
                        'meta_title' => $categoryData['meta_title'] ?? ($categoryData['name'].' gifts'),
                        'meta_description' => $categoryData['meta_description'] ?? ($categoryData['description'] ?? null),
                    ],
                );

                foreach ($categoryData['gifts'] as $giftIndex => $giftData) {
                    $this->seedGift(
                        $category,
                        $giftData,
                        $currencyCode,
                        $decimalPlaces,
                        ($giftIndex + 1) * 10,
                    );
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $giftData
     */
    private function seedGift(
        GiftCategory $category,
        array $giftData,
        string $currencyCode,
        int $decimalPlaces,
        int $sortOrder,
    ): void {
        $name = trim((string) ($giftData['name'] ?? ''));
        $slug = trim((string) ($giftData['slug'] ?? Str::slug($name)));

        if ($name === '' || $slug === '') {
            throw new InvalidArgumentException('Every gift catalogue entry needs a name and a valid slug.');
        }

        $imagePath = $this->imagePath($giftData['image'] ?? null);
        $days = $giftData['days'] ?? [2, 5];

        if (! is_array($days)
            || ! isset($days[0], $days[1])
            || ! is_numeric($days[0])
            || ! is_numeric($days[1])
            || (int) $days[0] < 0
            || (int) $days[1] < (int) $days[0]
            || (int) $days[1] > 65535) {
            throw new InvalidArgumentException("Gift [{$slug}] has an invalid delivery-day range.");
        }

        $maxPerOrder = (int) ($giftData['max'] ?? 10);

        if ($maxPerOrder < 1 || $maxPerOrder > 65535) {
            throw new InvalidArgumentException("Gift [{$slug}] has an invalid maximum quantity.");
        }

        $badge = $giftData['badge'] ?? null;

        if ($badge !== null && ! in_array($badge, Gift::BADGES, true)) {
            throw new InvalidArgumentException("Gift [{$slug}] has an invalid badge.");
        }

        $stock = $giftData['stock'] ?? null;

        if ($stock !== null && (! is_numeric($stock) || (int) $stock < 0)) {
            throw new InvalidArgumentException("Gift [{$slug}] has an invalid stock quantity.");
        }

        $gift = Gift::withTrashed()->firstOrNew(['slug' => $slug]);
        $isNew = ! $gift->exists;
        $gift->fill([
            'gift_category_id' => $category->getKey(),
            'name' => $name,
            'sku' => $giftData['sku'] ?? null,
            'short_description' => $giftData['short'] ?? null,
            'description' => $giftData['description'] ?? null,
            'image_path' => $imagePath,
            'currency_code' => $currencyCode,
            'price_minor' => $this->minor($giftData['price'] ?? '', $decimalPlaces),
            'compare_at_minor' => isset($giftData['compare_at'])
                ? $this->minor($giftData['compare_at'], $decimalPlaces)
                : null,
            'badge' => $badge,
            'is_active' => $giftData['active'] ?? true,
            'is_featured' => $giftData['featured'] ?? false,
            'max_per_order' => $maxPerOrder,
            'delivery_fee_minor' => $this->minor($giftData['delivery_fee'] ?? 0, $decimalPlaces),
            'delivery_fee_per' => GiftDeliveryFeePer::from(
                (string) ($giftData['fee_per'] ?? GiftDeliveryFeePer::Order->value),
            )->value,
            'free_delivery_over_minor' => isset($giftData['free_over'])
                ? $this->minor($giftData['free_over'], $decimalPlaces)
                : null,
            'delivery_min_days' => (int) $days[0],
            'delivery_max_days' => (int) $days[1],
            'delivery_countries' => $giftData['countries'] ?? null,
            'delivery_notes' => $giftData['delivery_notes'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        if ($isNew) {
            $gift->stock_quantity = $stock;
        }

        $gift->save();

        if ($gift->trashed()) {
            $gift->restore();
        }

        $this->syncGallery($gift, $giftData['gallery'] ?? []);
        $this->syncOptions($gift, $giftData['options'] ?? [], $decimalPlaces);
    }

    /**
     * @param  list<array<string, mixed>>  $gallery
     */
    private function syncGallery(Gift $gift, array $gallery): void
    {
        $paths = [];

        foreach ($gallery as $index => $imageData) {
            $path = $this->imagePath($imageData['image'] ?? null);
            $paths[] = $path;

            $gift->images()->updateOrCreate(
                ['path' => $path],
                [
                    'alt' => $imageData['alt'] ?? $gift->name,
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }

        if ($paths === []) {
            $gift->images()->delete();

            return;
        }

        $gift->images()->whereNotIn('path', $paths)->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     */
    private function syncOptions(Gift $gift, array $groups, int $decimalPlaces): void
    {
        $gift->optionGroups()->delete();

        foreach ($groups as $groupIndex => $groupData) {
            $group = $gift->optionGroups()->create([
                'name' => $groupData['name'],
                'type' => $groupData['type'] ?? 'buttons',
                'is_required' => $groupData['required'] ?? true,
                'sort_order' => ($groupIndex + 1) * 10,
            ]);

            foreach ($groupData['values'] as $valueIndex => $valueData) {
                $group->values()->create([
                    'label' => $valueData['label'],
                    'price_delta_minor' => $this->minor(
                        $valueData['delta'] ?? 0,
                        $decimalPlaces,
                        allowNegative: true,
                    ),
                    'hex_color' => $valueData['hex'] ?? null,
                    'is_default' => $valueData['default'] ?? false,
                    'is_available' => $valueData['available'] ?? true,
                    'sort_order' => ($valueIndex + 1) * 10,
                ]);
            }
        }
    }

    private function imagePath(mixed $filename): string
    {
        if (! is_string($filename) || trim($filename) === '') {
            throw new InvalidArgumentException('Every gift catalogue entry must reference a real image file.');
        }

        $filename = str_replace('\\', '/', trim($filename));
        $path = str_starts_with($filename, 'gifts/') ? $filename : 'gifts/'.$filename;

        if (str_starts_with($filename, '/') || preg_match('#(^|/)\.\.?(/|$)#', $path) === 1) {
            throw new InvalidArgumentException("Gift image path [{$filename}] is invalid.");
        }

        if (! Storage::disk('public')->exists($path)) {
            throw new InvalidArgumentException("Required gift image [{$path}] was not found on the public storage disk.");
        }

        return $path;
    }

    private function minor(string|int $amount, int $decimalPlaces, bool $allowNegative = false): int
    {
        $value = trim((string) $amount);

        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/D', $value, $matches) !== 1) {
            throw new InvalidArgumentException("Gift catalogue amount [{$value}] is invalid.");
        }

        $whole = ltrim($matches[2], '0') ?: '0';
        $fraction = $matches[3] ?? '';

        if (strlen($fraction) > $decimalPlaces) {
            throw new InvalidArgumentException("Gift catalogue amount [{$value}] has too many decimal places.");
        }

        $scale = 10 ** $decimalPlaces;
        $maximumWhole = (string) intdiv(PHP_INT_MAX, $scale);
        $fractionMinor = (int) str_pad($fraction, $decimalPlaces, '0');

        if (strlen($whole) > strlen($maximumWhole)
            || (strlen($whole) === strlen($maximumWhole) && strcmp($whole, $maximumWhole) > 0)
            || ((int) $whole === (int) $maximumWhole && $fractionMinor > PHP_INT_MAX % $scale)) {
            throw new InvalidArgumentException("Gift catalogue amount [{$value}] is too large.");
        }

        $minor = ((int) $whole * $scale) + $fractionMinor;

        if (($matches[1] ?? '') === '-') {
            if (! $allowNegative) {
                throw new InvalidArgumentException("Gift catalogue amount [{$value}] cannot be negative.");
            }

            $minor *= -1;
        }

        return $minor;
    }
}
