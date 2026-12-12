<?php

use App\Enums\KycVerificationStatus;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Support\Facades\Hash;

it('creates realistic listings across every marketplace category for a verified seller', function (): void {
    $this->freezeTime(function (): void {
        $this->seed([
            CurrencySeeder::class,
            MarketplaceCategorySeeder::class,
            MarketplaceDemoListingSeeder::class,
        ]);

        $seller = User::query()
            ->where('email', 'marketplace.seller@market-greenland.test')
            ->firstOrFail();
        $verification = $seller->kycVerifications()->latest('id')->firstOrFail();
        $subscription = $seller->sellerPlanSubscriptions()->latest('id')->firstOrFail();
        $listing = Product::query()
            ->with(['media', 'variants'])
            ->where('slug', 'instagram-business-account-established-audience')
            ->firstOrFail();
        $variantListing = Product::query()
            ->with('variants')
            ->where('slug', 'video-streaming-membership-annual')
            ->firstOrFail();

        expect($seller->email_verified_at)->not->toBeNull()
            ->and($seller->is_seller)->toBeTrue()
            ->and(Hash::check('password', $seller->password))->toBeTrue()
            ->and($verification->status)->toBe(KycVerificationStatus::Approved)
            ->and($verification->isApproved())->toBeTrue()
            ->and($subscription->status)->toBe(SellerPlanSubscriptionStatus::Expired)
            ->and($subscription->current_period_end->isPast())->toBeTrue();

        $this->assertDatabaseHas('seller_profiles', [
            'user_id' => $seller->id,
            'status' => 'active',
            'is_verified' => true,
        ]);
        $this->assertDatabaseHas('kyc_verifications', [
            'id' => $verification->id,
            'status' => KycVerificationStatus::Approved->value,
        ]);
        $this->assertDatabaseHas('seller_plan_subscriptions', [
            'id' => $subscription->id,
            'status' => SellerPlanSubscriptionStatus::Expired->value,
        ]);
        $this->assertDatabaseHas('product_media', [
            'product_id' => $listing->id,
            'path' => $listing->image,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $variantListing->id,
            'name' => '12 months',
        ]);
        $this->assertDatabaseCount('products', 17);

        expect(Product::query()->distinct()->count('category_id'))
            ->toBe(Category::query()->where('is_active', true)->count())
            ->and(Product::query()->where('image', 'not like', 'https://images.unsplash.com/%')->count())
            ->toBe(0)
            ->and($listing->media->count())
            ->toBe(1)
            ->and($listing->media->first()?->path)
            ->toBe($listing->image)
            ->and($variantListing->variants->pluck('name')->all())
            ->toContain('12 months');
    });
});

it('replaces legacy listing slugs and remains idempotent when reseeded', function (): void {
    $this->freezeTime(function (): void {
        $this->seed([
            CurrencySeeder::class,
            MarketplaceCategorySeeder::class,
            MarketplaceDemoListingSeeder::class,
        ]);

        $listing = Product::query()
            ->where('slug', 'instagram-business-account-established-audience')
            ->firstOrFail();
        $listingId = $listing->id;
        $variantListing = Product::query()
            ->where('slug', 'video-streaming-membership-annual')
            ->firstOrFail();
        $variantListingId = $variantListing->id;
        $legacySlug = 'demo-aged-business-profile';

        $listing->update([
            'slug' => $legacySlug,
            'title' => 'Aged business profile demo',
            'image' => 'marketplace/products/demo-profile.svg',
        ]);

        $this->seed(MarketplaceDemoListingSeeder::class);
        $this->seed(MarketplaceDemoListingSeeder::class);

        $this->assertDatabaseCount('products', 17);
        $this->assertDatabaseCount('seller_plan_subscriptions', 1);
        $this->assertDatabaseMissing('products', ['slug' => $legacySlug]);
        $this->assertDatabaseHas('products', [
            'id' => $listingId,
            'slug' => 'instagram-business-account-established-audience',
            'title' => 'Instagram business account with established audience',
            'image' => 'https://images.unsplash.com/photo-1611162616305-c69b3fa7fbe0?auto=format&fit=crop&w=1200&h=900&q=85',
        ]);

        $listing = Product::query()
            ->with(['media', 'variants'])
            ->findOrFail($listingId);
        $variantListing = Product::query()
            ->with('variants')
            ->findOrFail($variantListingId);

        expect($listing->media->count())->toBe(1)
            ->and($variantListing->variants->count())->toBe(3);
    });
});
