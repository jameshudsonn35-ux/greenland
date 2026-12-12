<?php

namespace Database\Seeders\Demo;

use App\Enums\KycVerificationStatus;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Enums\StoryStatus;
use App\Models\Currency;
use App\Models\KycLevel;
use App\Models\KycVerification;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\SellerProfile;
use App\Models\User;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MarketplaceUserSeeder extends Seeder
{
    public const ACCOUNT_EMAIL = 'marketplace.seller@market-greenland.test';

    public const ACCOUNT_NAME = 'Kelechi Okafor';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Marketplace account seed data is restricted to local and testing environments.');

            return;
        }

        if (! Currency::query()->where('code', 'USD')->exists()) {
            $this->command?->error('Seed currencies first: php artisan db:seed --class=CurrencySeeder');

            return;
        }

        $this->ensureSellerPlan();

        $user = DB::transaction(function (): User {
            $kycLevel = $this->kycLevel();
            $user = $this->user($kycLevel);

            $this->sellerProfile($user);
            $this->stories($user);
            $this->approvedKyc($user, $kycLevel);
            $this->expiredSellerPlan($user);

            return $user;
        });

        $this->command?->info("Marketplace account ready: {$user->name}");
    }

    private function ensureSellerPlan(): void
    {
        $hasMonthlyUsdPlan = SellerPlan::query()
            ->where('is_active', true)
            ->whereHas('prices', fn ($query) => $query
                ->where('billing_cycle', 'monthly')
                ->where('currency_code', 'USD')
                ->where('is_active', true))
            ->exists();

        if (! $hasMonthlyUsdPlan) {
            $this->call(SellerPlanSeeder::class);
        }
    }

    private function kycLevel(): KycLevel
    {
        $level = KycLevel::query()->where('is_active', true)->orderBy('level')->first();

        if ($level !== null) {
            return $level;
        }

        if (KycLevel::query()->exists()) {
            throw new RuntimeException('An active KYC level is required before seeding the marketplace account.');
        }

        return KycLevel::query()->create([
            'level' => 1,
            'name' => 'Marketplace identity verification',
            'description' => 'Identity verification for marketplace seller access.',
            'requirements' => ['identity_document', 'selfie'],
            'provider' => 'toden',
            'limit_currency' => 'USD',
            'is_active' => true,
        ]);
    }

    private function user(KycLevel $kycLevel): User
    {
        $user = User::withTrashed()->where('email', self::ACCOUNT_EMAIL)->first();
        $user ??= User::factory()->make([
            'email' => self::ACCOUNT_EMAIL,
            'name' => self::ACCOUNT_NAME,
        ]);

        if ($user->trashed()) {
            $user->restore();
        }

        $username = $user->username ?: Str::slug($user->name, '_');
        $usernameQuery = User::query()->where('username', $username);

        if ($user->exists) {
            $usernameQuery->where('id', '!=', $user->getKey());
        }

        if ($usernameQuery->exists()) {
            $username .= '_'.Str::lower(Str::random(6));
        }

        $user->forceFill([
            'email' => self::ACCOUNT_EMAIL,
            'name' => self::ACCOUNT_NAME,
            'email_verified_at' => $user->email_verified_at ?? now()->subMonths(4),
            'password' => 'password',
            'username' => $username,
            'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=640&h=640&q=85',
            'country_code' => 'US',
            'locale' => 'en',
            'display_currency' => 'USD',
            'theme' => 'system',
            'status' => 'active',
            'is_seller' => true,
            'kyc_level' => $kycLevel->level,
        ])->save();

        return $user;
    }

    private function sellerProfile(User $user): SellerProfile
    {
        $profile = SellerProfile::query()->firstOrNew(['user_id' => $user->id]);
        $nameWithoutTitle = preg_replace('/^(?:Mr|Mrs|Ms|Miss|Dr)\.?\s+/i', '', $user->name) ?? $user->name;
        $firstName = Str::before($nameWithoutTitle, ' ');
        $storeName = "{$firstName} Digital Studio";
        $slug = Str::slug($storeName);

        if (SellerProfile::query()->where('slug', $slug)->where('user_id', '!=', $user->id)->exists()) {
            $slug .= '-'.$user->id;
        }

        $profile->forceFill([
            'store_name' => $storeName,
            'slug' => $slug,
            'tagline' => 'Thoughtfully selected digital products and services',
            'bio' => 'An independent digital studio offering carefully selected software, creative resources, and online services with clear delivery details and responsive support.',
            'media_type' => 'image',
            'image' => $user->avatar,
            'image_alt' => "{$storeName} profile photo",
            'banner_image' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1600&h=520&q=85',
            'country_code' => 'US',
            'social_links' => [],
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now()->subMonths(3),
            'last_seen_at' => now()->subMinutes(8),
        ])->save();

        return $profile;
    }

    private function stories(User $user): void
    {
        $publishedAt = now();
        $storyPosts = [
            [
                'caption' => 'Fresh digital finds are here. Explore the latest additions to our store.',
                'background' => 'linear-gradient(135deg,#16a34a,#065f09)',
            ],
            [
                'caption' => 'Need a hand choosing? Send us a message and we will help you find the right fit.',
                'background' => 'linear-gradient(135deg,#0f766e,#164e63)',
            ],
            [
                'caption' => 'Thanks for supporting independent digital creators. New updates are coming soon!',
                'background' => 'linear-gradient(135deg,#7c3aed,#4c1d95)',
            ],
        ];

        foreach ($storyPosts as $storyPost) {
            $user->stories()->updateOrCreate(
                ['caption' => $storyPost['caption']],
                [
                    'background' => $storyPost['background'],
                    'status' => StoryStatus::Active,
                    'published_at' => $publishedAt,
                    'expires_at' => $publishedAt->copy()->addHours(24),
                ],
            );
        }
    }

    private function approvedKyc(User $user, KycLevel $kycLevel): KycVerification
    {
        $verification = $user->kycVerifications()->latest('id')->first() ?? new KycVerification;
        $submittedAt = now()->subMonths(3);

        $verification->forceFill([
            'reference' => $verification->reference ?: 'MKT-KYC-'.$user->id,
            'user_id' => $user->id,
            'kyc_level_id' => $kycLevel->id,
            'subject_type' => 'business',
            'provider' => $kycLevel->provider,
            'status' => KycVerificationStatus::Approved,
            'decision' => 'approved',
            'submitted_at' => $submittedAt,
            'completed_at' => $submittedAt->copy()->addMinutes(8),
            'decided_at' => $submittedAt->copy()->addMinutes(12),
            'expires_at' => null,
            'attempts' => 1,
        ])->save();

        return $verification;
    }

    private function expiredSellerPlan(User $user): SellerPlanSubscription
    {
        $plan = SellerPlan::query()
            ->where('is_active', true)
            ->whereHas('prices', fn ($query) => $query
                ->where('billing_cycle', 'monthly')
                ->where('currency_code', 'USD')
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->first();

        if ($plan === null) {
            throw new RuntimeException('An active monthly USD seller plan is required for the marketplace account.');
        }

        $price = SellerPlanPrice::query()
            ->where('seller_plan_id', $plan->id)
            ->where('billing_cycle', 'monthly')
            ->where('currency_code', 'USD')
            ->where('is_active', true)
            ->orderByDesc('effective_from')
            ->firstOrFail();
        $subscription = SellerPlanSubscription::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first() ?? new SellerPlanSubscription;
        $periodStart = now()->subMonths(4);
        $periodEnd = now()->subMonths(3);

        $subscription->forceFill([
            'uuid' => $subscription->uuid ?: (string) Str::uuid(),
            'user_id' => $user->id,
            'seller_plan_id' => $plan->id,
            'seller_plan_price_id' => $price->id,
            'status' => SellerPlanSubscriptionStatus::Expired,
            'billing_cycle' => 'monthly',
            'currency_code' => 'USD',
            'amount' => $price->amount,
            'commission_rate_snapshot' => $plan->commission_rate,
            'plan_version' => $plan->version,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'trial_ends_at' => null,
            'grace_ends_at' => $periodEnd->copy()->addDays(3),
            'auto_renew' => false,
            'cancel_at_period_end' => false,
            'canceled_at' => null,
            'ended_at' => $periodEnd,
            'provider_subscription_ref' => null,
        ])->save();

        return $subscription;
    }
}
