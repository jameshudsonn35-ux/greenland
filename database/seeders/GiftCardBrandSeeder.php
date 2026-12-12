<?php

namespace Database\Seeders;

use App\Models\GiftCardBrand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GiftCardBrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = require database_path('seeders/data/gift-card-brands.php');

        DB::transaction(function () use ($brands): void {
            foreach ($brands as $index => $definition) {
                $image = 'gift-card-brands/'.$definition['image'];

                if (! Storage::disk('public')->exists($image)) {
                    throw new RuntimeException("Gift-card brand image [{$image}] is missing from the public disk.");
                }

                $brand = GiftCardBrand::query()->firstOrNew(['code' => $definition['code']]);
                $isNew = ! $brand->exists;
                $brand->fill([
                    'name' => $definition['name'],
                    'slug' => $definition['slug'],
                    'category' => $definition['category'],
                    'supported_currencies' => null,
                    'supported_types' => ['ecode', 'digital', 'physical'],
                    'redemption_notes' => __('Check the card region, currency, expiry, and redemption rules with the issuer before buying.'),
                ]);

                if ($isNew) {
                    $brand->fill([
                        'media_type' => 'image',
                        'image' => $image,
                        'image_alt' => $definition['name'].' gift card logo',
                        'color' => $definition['color'],
                        'is_active' => true,
                        'sort_order' => ($index + 1) * 10,
                    ]);
                } else {
                    if (blank($brand->image)) {
                        $brand->image = $image;
                        $brand->media_type = 'image';
                        $brand->image_alt ??= $definition['name'].' gift card logo';
                    }

                    $brand->color ??= $definition['color'];
                }

                $brand->save();
            }
        });

        $this->command?->info('Gift-card brands seeded: '.count($brands));
    }
}
