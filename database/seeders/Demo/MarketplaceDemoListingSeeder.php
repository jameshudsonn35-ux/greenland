<?php

namespace Database\Seeders\Demo;

use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Currency;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MarketplaceDemoListingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Marketplace listings are restricted to local and testing environments.');

            return;
        }

        if (! Currency::query()->where('code', 'USD')->exists()) {
            $this->command?->error('Seed currencies first: php artisan db:seed --class=CurrencySeeder');

            return;
        }

        $this->call(MarketplaceUserSeeder::class);
        $seller = User::query()->where('email', MarketplaceUserSeeder::ACCOUNT_EMAIL)->first();

        if ($seller === null) {
            $this->command?->error('The marketplace account could not be created.');

            return;
        }

        $listings = $this->listings();
        $categories = Category::query()
            ->whereIn('slug', array_values(array_unique(array_column($listings, 'category'))))
            ->where('is_active', true)
            ->get()
            ->keyBy('slug');
        $created = 0;
        $processed = 0;

        foreach ($listings as $listing) {
            $category = $categories->get($listing['category']);

            if ($category === null) {
                $this->command?->warn("Marketplace category [{$listing['category']}] is missing or inactive.");

                continue;
            }

            [$product, $wasCreated] = DB::transaction(
                fn (): array => $this->upsertListing($seller, $category, $listing),
            );
            $created += (int) $wasCreated;
            $processed++;
        }

        $this->command?->info("Marketplace listings ready: {$processed} processed, {$created} created.");
    }

    /**
     * @param  array<string, mixed>  $listing
     * @return array{Product, bool}
     */
    private function upsertListing(User $seller, Category $category, array $listing): array
    {
        $product = Product::withTrashed()->where('slug', $listing['slug'])->first();

        if ($product === null && isset($listing['legacy_slug'])) {
            $product = Product::withTrashed()->where('slug', $listing['legacy_slug'])->first();
        }

        $wasCreated = $product === null;
        $product ??= new Product;

        if ($product->trashed()) {
            $product->restore();
        }

        $image = $this->photoUrl($listing['photo']);
        $publishedAt = now()->subDays($listing['age_days']);

        $product->forceFill([
            'uuid' => $product->uuid ?: (string) Str::uuid(),
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'slug' => $listing['slug'],
            'title' => $listing['title'],
            'summary' => $listing['summary'],
            'description' => $listing['description'],
            'media_type' => 'image',
            'image' => $image,
            'image_alt' => $listing['image_alt'],
            'platform' => $listing['platform'] ?? null,
            'fulfillment_mode' => 'manual',
            'delivery_estimate' => $listing['delivery'],
            'min_quantity' => 1,
            'max_quantity' => $listing['max_quantity'] ?? 5,
            'price' => $listing['price'],
            'compare_at_price' => $listing['compare_at_price'] ?? null,
            'currency_code' => 'USD',
            'stock_quantity' => null,
            'status' => 'active',
            'is_featured' => $listing['featured'] ?? false,
            'badge' => $listing['badge'] ?? null,
            'terms' => $listing['terms'],
            'attributes' => null,
            'published_at' => $publishedAt,
        ])->save();

        $product->media()->delete();
        $product->media()->create([
            'type' => 'image',
            'path' => $image,
            'alt' => $listing['image_alt'],
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $product->variants()->delete();

        foreach ($listing['variants'] ?? [] as $order => [$name, $price]) {
            $product->variants()->create([
                'name' => $name,
                'price' => $price,
                'stock_quantity' => null,
                'is_active' => true,
                'sort_order' => ($order + 1) * 10,
            ]);
        }

        $product->attributeValues()->delete();
        $attributeValues = $listing['attributes'] ?? [];

        if ($attributeValues !== []) {
            $definitions = CategoryAttribute::query()
                ->where('category_id', $category->id)
                ->whereIn('key', array_keys($attributeValues))
                ->get()
                ->keyBy('key');

            foreach ($attributeValues as $key => $value) {
                $definition = $definitions->get($key);

                if ($definition === null) {
                    throw new RuntimeException("Marketplace attribute [{$key}] is missing from category [{$category->slug}].");
                }

                $product->attributeValues()->create([
                    'category_attribute_id' => $definition->id,
                    'value' => (string) $value,
                ]);
            }
        }

        return [$product, $wasCreated];
    }

    private function photoUrl(string $photoId): string
    {
        return "https://images.unsplash.com/photo-{$photoId}?auto=format&fit=crop&w=1200&h=900&q=85";
    }

    /** @return list<array<string, mixed>> */
    private function listings(): array
    {
        return [
            [
                'slug' => 'instagram-business-account-established-audience',
                'legacy_slug' => 'demo-aged-business-profile',
                'category' => 'social-media-accounts',
                'title' => 'Instagram business account with established audience',
                'summary' => 'Established US business profile with recovery access and a consistent posting history.',
                'description' => 'A business-ready social profile with an established history, a clear account overview, and recovery access included. The handover is completed privately, with time for the buyer to review access and update recovery details.',
                'terms' => 'The buyer is responsible for reviewing platform terms and updating all recovery details immediately after handover.',
                'image_alt' => 'Person using a social media app on a smartphone',
                'photo' => '1611162616305-c69b3fa7fbe0',
                'platform' => 'Instagram',
                'delivery' => 'Within 2 hours',
                'price' => '129.00',
                'compare_at_price' => '149.00',
                'featured' => true,
                'age_days' => 24,
                'attributes' => ['account_age' => '4y_plus', 'followers' => '12400', 'country' => 'US', 'account_type' => 'business', 'email_included' => '1', 'verification' => 'email'],
            ],
            [
                'slug' => 'creator-account-engaged-audience',
                'legacy_slug' => 'demo-creator-profile',
                'category' => 'social-media-accounts',
                'title' => 'Creator account with engaged audience',
                'summary' => 'Established creator profile with a focused lifestyle audience and complete access handover.',
                'description' => 'A creator-focused social profile with an established posting history and an audience centred on lifestyle content. The listing includes account access, recovery details, and a guided handover.',
                'terms' => 'The buyer must follow the platform’s account transfer rules and update recovery information after delivery.',
                'image_alt' => 'Creator reviewing social content on a mobile phone',
                'photo' => '1611162616305-c69b3fa7fbe0',
                'platform' => 'TikTok',
                'delivery' => 'Within 3 hours',
                'price' => '84.00',
                'age_days' => 18,
                'attributes' => ['account_age' => '2_4y', 'followers' => '8300', 'country' => 'CA', 'account_type' => 'creator', 'email_included' => '1'],
            ],
            [
                'slug' => 'entertainment-membership-annual',
                'category' => 'premium-subscriptions',
                'title' => 'Entertainment membership, 12 months',
                'summary' => 'Annual entertainment access with activation on the buyer’s own account.',
                'description' => 'A twelve-month entertainment membership activated on the buyer’s own account. The seller provides clear setup instructions and confirms activation before the order is marked complete.',
                'terms' => 'Regional availability and account eligibility vary by provider. No password sharing is required.',
                'image_alt' => 'Cinema screen showing a film before a screening',
                'photo' => '1489599849927-2ee91cede3ba',
                'platform' => 'Entertainment',
                'delivery' => 'Within 1 hour',
                'price' => '46.00',
                'compare_at_price' => '59.00',
                'age_days' => 32,
                'variants' => [['12 months', '46.00'], ['6 months', '25.00'], ['1 month', '5.00']],
            ],
            [
                'slug' => 'video-streaming-membership-annual',
                'legacy_slug' => 'demo-streaming-plan-12m',
                'category' => 'streaming-entertainment',
                'title' => 'Video streaming membership, 12 months',
                'summary' => 'Annual streaming access activated on your own eligible account.',
                'description' => 'A twelve-month video streaming membership for an eligible account. Activation is completed using the buyer’s own credentials, with region and renewal details confirmed before purchase.',
                'terms' => 'The buyer must have an eligible account in the supported region. The subscription does not renew automatically.',
                'image_alt' => 'Home entertainment setup ready for streaming',
                'photo' => '1574375927938-d5a98e8ffe85',
                'platform' => 'Streaming',
                'delivery' => 'Within 1 hour',
                'price' => '54.00',
                'compare_at_price' => '68.00',
                'age_days' => 45,
                'variants' => [['12 months', '54.00'], ['6 months', '30.00'], ['1 month', '6.50']],
                'attributes' => ['service_name' => 'Video streaming', 'duration_months' => '12', 'activation' => 'own_account', 'region' => 'US', 'renewal' => 'none'],
            ],
            [
                'slug' => 'privacy-suite-multi-device-annual',
                'legacy_slug' => 'demo-vpn-annual',
                'category' => 'vpn-privacy',
                'title' => 'Multi-device privacy suite, 12 months',
                'summary' => 'One-year privacy subscription for up to five personal devices.',
                'description' => 'A one-year privacy subscription with coverage for up to five personal devices. The seller provides an invitation link and setup guidance; the buyer keeps control of their own account.',
                'terms' => 'The subscription is for personal use and is subject to the provider’s regional availability and terms.',
                'image_alt' => 'Secure server equipment in a data centre',
                'photo' => '1558494949-ef010cbdcc31',
                'platform' => 'Privacy',
                'delivery' => 'Within 1 hour',
                'price' => '32.00',
                'compare_at_price' => '40.00',
                'featured' => true,
                'age_days' => 13,
                'variants' => [['12 months', '32.00'], ['6 months', '18.00'], ['1 month', '4.00']],
                'attributes' => ['service_name' => 'Privacy suite', 'duration_months' => '12', 'activation' => 'invite', 'region' => 'US', 'renewal' => 'none'],
            ],
            [
                'slug' => 'ai-writing-research-membership',
                'legacy_slug' => 'demo-ai-assistant-plan',
                'category' => 'productivity-ai-tools',
                'title' => 'AI writing and research membership, 3 months',
                'summary' => 'Three months of productivity tools for drafting, research, and everyday planning.',
                'description' => 'A three-month productivity membership for writing, research, and planning workflows. Activation is completed on the buyer’s own account, with a short setup guide included.',
                'terms' => 'The buyer must meet the provider’s account and regional eligibility requirements. The membership is not transferable after activation.',
                'image_alt' => 'Laptop displaying a creative digital workspace',
                'photo' => '1677442136019-21780ecad995',
                'platform' => 'AI tools',
                'delivery' => 'Within 2 hours',
                'price' => '39.00',
                'age_days' => 9,
                'variants' => [['3 months', '39.00'], ['1 month', '15.00']],
                'attributes' => ['service_name' => 'AI productivity tools', 'duration_months' => '3', 'activation' => 'own_account', 'region' => 'US', 'renewal' => 'none'],
            ],
            [
                'slug' => 'lossless-music-membership-six-months',
                'legacy_slug' => 'demo-music-plan',
                'category' => 'music-audio',
                'title' => 'Lossless music membership, 6 months',
                'summary' => 'Ad-free listening with high-quality audio on your own account.',
                'description' => 'Six months of ad-free music listening with high-quality audio. The seller shares activation instructions and confirms the membership is active before delivery is complete.',
                'terms' => 'Availability depends on the buyer’s account region. The membership does not renew automatically.',
                'image_alt' => 'Headphones and audio equipment in a home studio',
                'photo' => '1511379938547-c1f69419868d',
                'platform' => 'Music',
                'delivery' => 'Within 1 hour',
                'price' => '24.00',
                'age_days' => 38,
                'variants' => [['6 months', '24.00'], ['3 months', '13.00'], ['1 month', '5.00']],
                'attributes' => ['service_name' => 'Music streaming', 'duration_months' => '6', 'activation' => 'own_account', 'region' => 'US', 'renewal' => 'none'],
            ],
            [
                'slug' => 'pc-game-collection-four-titles',
                'category' => 'gaming',
                'title' => 'PC game collection, 4 titles',
                'summary' => 'A curated collection of four independent PC games delivered as redeemable codes.',
                'description' => 'A four-title PC game collection delivered as redeemable codes. The listing includes a region-compatibility check and step-by-step redemption instructions.',
                'terms' => 'Codes are valid for the stated region and must be redeemed through the supported PC gaming platform.',
                'image_alt' => 'Players competing at a gaming event',
                'photo' => '1542751371-adc38448a05e',
                'platform' => 'PC gaming',
                'delivery' => 'Within 30 minutes',
                'price' => '28.00',
                'age_days' => 21,
                'variants' => [['4 titles', '28.00'], ['8 titles', '49.00']],
            ],
            [
                'slug' => 'pc-game-wallet-credit-twenty',
                'legacy_slug' => 'demo-game-wallet-20',
                'category' => 'game-credit-wallets',
                'title' => 'PC gaming wallet credit, $20',
                'summary' => 'Twenty dollars of regional wallet credit delivered as a redemption code.',
                'description' => 'A $20 PC gaming wallet code for the stated region. Delivery includes the code and clear redemption steps; buyers should confirm their account region before ordering.',
                'terms' => 'Codes are region-specific, non-refundable after delivery, and must be redeemed on the matching account region.',
                'image_alt' => 'Game controller beside a gaming setup',
                'photo' => '1606144042614-b2417e99c4e3',
                'platform' => 'PC gaming',
                'delivery' => 'Within 30 minutes',
                'price' => '19.20',
                'age_days' => 27,
                'variants' => [['$20 credit', '19.20'], ['$50 credit', '47.80']],
                'attributes' => ['platform_name' => 'PC gaming', 'credit_value' => '20 USD', 'region' => 'US', 'delivery_format' => 'code'],
            ],
            [
                'slug' => 'competitive-game-account-level-forty-two',
                'legacy_slug' => 'demo-game-account',
                'category' => 'game-accounts-items',
                'title' => 'Competitive game account, level 42',
                'summary' => 'Level 42 account with recovery access and a guided handover.',
                'description' => 'A level 42 competitive gaming account with its current progression and recovery access documented. The seller provides a guided handover and time for the buyer to confirm access.',
                'terms' => 'The buyer is responsible for following the game publisher’s account policies and changing recovery details after transfer.',
                'image_alt' => 'Gaming setup with a controller and monitor',
                'photo' => '1493711662062-fa541adb3fc8',
                'platform' => 'PC gaming',
                'delivery' => 'Within 2 hours',
                'price' => '72.00',
                'age_days' => 16,
                'attributes' => ['game' => 'Competitive PC game', 'level_rank' => 'Level 42', 'region' => 'US', 'email_included' => '1'],
            ],
            [
                'slug' => 'software-utility-bundle-annual',
                'category' => 'software-licenses',
                'title' => 'Desktop utility bundle, 12 months',
                'summary' => 'A year of essential desktop utilities with clear device and activation details.',
                'description' => 'A twelve-month desktop utility bundle for one personal workstation. The seller provides the licence information and installation guidance after purchase.',
                'terms' => 'The licence is intended for one personal device and is subject to the publisher’s terms.',
                'image_alt' => 'Computer components arranged on a workbench',
                'photo' => '1518770660439-4636190af475',
                'platform' => 'Desktop software',
                'delivery' => 'Within 1 hour',
                'price' => '34.00',
                'age_days' => 52,
            ],
            [
                'slug' => 'operating-system-retail-license-one-device',
                'legacy_slug' => 'demo-os-licence',
                'category' => 'operating-systems',
                'title' => 'Operating system retail licence, 1 device',
                'summary' => 'Retail licence for one compatible computer with installation guidance.',
                'description' => 'A retail operating system licence for one compatible computer. The order includes a licence key and installation guidance, with activation support available if required.',
                'terms' => 'Check device compatibility before ordering. The licence is for one device and cannot be resold after activation.',
                'image_alt' => 'Laptop computer on a desk in a bright workspace',
                'photo' => '1517694712202-14dd9538aa97',
                'platform' => 'Windows',
                'delivery' => 'Within 1 hour',
                'price' => '39.00',
                'age_days' => 41,
                'attributes' => ['product_name' => 'Operating system licence', 'license_type' => 'retail', 'devices' => '1', 'language' => 'English', 'lifetime' => '1'],
            ],
            [
                'slug' => 'office-productivity-suite-one-device',
                'legacy_slug' => 'demo-office-licence',
                'category' => 'office-productivity',
                'title' => 'Office productivity suite, 1 device',
                'summary' => 'Productivity applications for one computer, with setup instructions.',
                'description' => 'A productivity suite for one computer, suitable for documents, spreadsheets, and presentations. Delivery includes activation instructions and support for common setup questions.',
                'terms' => 'The buyer should verify operating system compatibility before purchase. Licence use is subject to the publisher’s terms.',
                'image_alt' => 'Colleagues working together around a table',
                'photo' => '1522202176988-66273c2fd55f',
                'platform' => 'Office software',
                'delivery' => 'Within 1 hour',
                'price' => '31.00',
                'age_days' => 34,
                'attributes' => ['product_name' => 'Office productivity suite', 'license_type' => 'subscription', 'devices' => '1', 'language' => 'English', 'lifetime' => '0'],
            ],
            [
                'slug' => 'endpoint-security-five-devices-one-year',
                'category' => 'security-antivirus',
                'title' => 'Endpoint security, 5 devices, 12 months',
                'summary' => 'One-year device protection for a household of up to five devices.',
                'description' => 'A twelve-month endpoint security subscription covering up to five compatible devices. The seller shares the activation steps and confirms the licence term before completing delivery.',
                'terms' => 'The subscription is for personal use, is region-specific, and follows the publisher’s licence terms.',
                'image_alt' => 'Cybersecurity workstation with secure network graphics',
                'photo' => '1550751827-4bd374c3f58b',
                'platform' => 'Security software',
                'delivery' => 'Within 1 hour',
                'price' => '27.00',
                'age_days' => 11,
                'attributes' => ['product_name' => 'Endpoint security suite', 'license_type' => 'subscription', 'devices' => '5', 'language' => 'English', 'lifetime' => '0'],
            ],
            [
                'slug' => 'responsive-creative-studio-template',
                'legacy_slug' => 'demo-landing-template',
                'category' => 'website-templates',
                'title' => 'Responsive creative studio website template',
                'summary' => 'Eight-page responsive template with clean HTML and CSS source files.',
                'description' => 'A responsive eight-page website template for creative studios and independent portfolios. The download includes organised HTML and CSS source files, mobile layouts, and a single-site licence.',
                'terms' => 'The licence covers one website. Resale, redistribution, or inclusion in another template marketplace is not permitted.',
                'image_alt' => 'Developer building a website on a laptop',
                'photo' => '1498050108023-c5249f4df085',
                'platform' => 'HTML/CSS',
                'delivery' => 'Within 15 minutes',
                'price' => '46.00',
                'age_days' => 7,
                'featured' => true,
                'attributes' => ['framework' => 'html', 'pages' => '8', 'license' => 'single', 'responsive' => '1'],
            ],
            [
                'slug' => 'editorial-lightroom-preset-collection',
                'legacy_slug' => 'demo-photo-presets',
                'category' => 'digital-products',
                'title' => 'Editorial photo preset collection',
                'summary' => 'A 40-preset collection for consistent portrait and travel edits.',
                'description' => 'A collection of 40 photo presets designed for portrait and travel images. Files include mobile and desktop formats, a quick-start guide, and free updates for this collection.',
                'terms' => 'Digital files are delivered electronically. The purchase is for personal use and is not refundable after download.',
                'image_alt' => 'Digital creative workspace with laptop and camera',
                'photo' => '1531297484001-80022131f5a1',
                'platform' => 'Photography',
                'delivery' => 'Within 15 minutes',
                'price' => '16.00',
                'age_days' => 29,
                'attributes' => ['format' => 'preset', 'file_size' => '48 MB', 'language' => 'English', 'updates' => '1'],
            ],
            [
                'slug' => 'product-design-foundations-course',
                'legacy_slug' => 'demo-design-course',
                'category' => 'online-learning',
                'title' => 'Product design foundations course',
                'summary' => 'A 12-hour self-paced course covering research, wireframes, and prototyping.',
                'description' => 'A practical, self-paced introduction to product design. The 12-hour course covers user research, wireframing, prototyping, and portfolio-ready exercises, with a completion certificate included.',
                'terms' => 'Course access is for one learner. Materials may not be redistributed or resold.',
                'image_alt' => 'Student studying course material at a desk',
                'photo' => '1501504905252-473c47e087f8',
                'platform' => 'Design education',
                'delivery' => 'Within 15 minutes',
                'price' => '69.00',
                'age_days' => 20,
                'attributes' => ['level' => 'beginner', 'duration_hours' => '12', 'language' => 'English', 'certificate' => '1'],
            ],
        ];
    }
}
