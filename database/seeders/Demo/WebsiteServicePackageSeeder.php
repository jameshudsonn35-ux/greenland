<?php

namespace Database\Seeders\Demo;

use App\Enums\ServiceType;
use App\Enums\WebsiteServicePackageLicenseType;
use App\Enums\WebsiteServicePackageStatus;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Currency;
use App\Models\WebsiteServicePackage;
use Illuminate\Database\Seeder;

class WebsiteServicePackageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Website service demo packages are restricted to local and testing environments.');

            return;
        }

        if (WebsiteServicePackage::withTrashed()->where('code', 'DEMO-BIZ-STARTER')->exists()) {
            $this->command?->info('Website service demo package already exists; leaving it unchanged.');

            return;
        }

        $category = Category::query()
            ->where('slug', 'website-services')
            ->where('service_type', ServiceType::WebsiteTemplate->value)
            ->where('is_active', true)
            ->first();
        $adminId = Admin::query()->where('status', 'active')->value('id');

        if ($category === null || $adminId === null || ! Currency::query()->where('code', 'USD')->where('is_active', true)->exists()) {
            $this->command?->warn('Seed the website service category, an active admin, and USD before the website demo package.');

            return;
        }

        WebsiteServicePackage::query()->create([
            'code' => 'DEMO-BIZ-STARTER',
            'category_id' => $category->getKey(),
            'created_by_admin_id' => $adminId,
            'name' => 'Small Business Starter Website',
            'slug' => 'small-business-starter-website',
            'short_description' => 'A responsive, polished website package for a growing local business.',
            'description' => 'A practical five-page business website with a clear contact path, mobile-first layouts, and a straightforward handover package.',
            'website_type' => 'business',
            'media_type' => 'image',
            'image' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1200&h=900&q=85',
            'image_alt' => 'Modern desk with a laptop displaying a website',
            'gallery' => [],
            'price_minor' => 14900,
            'currency_code' => 'USD',
            'delivery_days' => 10,
            'technology_stack' => ['Laravel', 'Tailwind CSS'],
            'features' => ['Responsive layout', 'Contact form', 'Basic search metadata', 'Launch checklist'],
            'pages' => ['Home', 'About', 'Services', 'Contact', 'Privacy'],
            'deliverables' => ['Website source code', 'Setup instructions', 'Handover checklist'],
            'requirements' => ['Business description', 'Logo and brand colors', 'Page copy and contact details'],
            'responsive' => true,
            'admin_dashboard' => false,
            'source_code_included' => true,
            'documentation_included' => true,
            'installation_included' => false,
            'hosting_included' => false,
            'domain_included' => false,
            'support_days' => 14,
            'revision_limit' => 2,
            'license_type' => WebsiteServicePackageLicenseType::MultiUse,
            'license_notes' => 'Demo catalog entry. Hosting, domain registration, and third-party fees are not included.',
            'status' => WebsiteServicePackageStatus::Published,
            'is_featured' => true,
            'sort_order' => 10,
            'published_at' => now(),
        ]);

        $this->command?->info('Website service demo package seeded.');
    }
}
