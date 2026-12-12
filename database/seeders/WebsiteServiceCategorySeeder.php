<?php

namespace Database\Seeders;

use App\Enums\ServiceType;
use App\Models\Category;
use Illuminate\Database\Seeder;

class WebsiteServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::withTrashed()->where('slug', 'website-services')->first();

        if ($category !== null) {
            if ($category->trashed()) {
                $category->restore();
            }

            return;
        }

        Category::query()->create([
            'slug' => 'website-services',
            'name' => 'Website services',
            'description' => 'Website packages and custom website projects fulfilled by Greenland staff.',
            'service_type' => ServiceType::WebsiteTemplate->value,
            'is_active' => true,
            'is_featured' => true,
            'requires_seller_kyc' => false,
            'requires_provider' => false,
            'is_admin_fulfilled' => true,
            'sort_order' => 70,
            'meta_title' => 'Website services',
            'meta_description' => 'Ready-made websites and custom website projects delivered by Greenland.',
            'media_type' => 'image',
            'image' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1200&h=800&q=85',
            'image_alt' => 'Developer working at a computer',
            'color' => '#8b5cf6',
        ]);
    }
}
