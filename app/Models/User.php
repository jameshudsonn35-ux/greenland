<?php

namespace App\Models;

use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Enums\SellerFeatureKey;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $status
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'two_factor_secret', 'two_factor_recovery_codes'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'username', 'phone', 'avatar', 'country_code', 'locale', 'display_currency', 'theme', 'referral_code', 'referred_by'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    protected $attributes = [
        'status' => 'active',
    ];

    /** @use HasFactory<UserFactory> */
    use Concerns\HasCanonicalEmail, HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes , TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'is_seller' => 'boolean',
        ];
    }

    /** @return HasMany<KycVerification, $this> */
    public function kycVerifications(): HasMany
    {
        return $this->hasMany(KycVerification::class);
    }

    /** @return HasOne<KycVerification, $this> */
    public function latestKycVerification(
        KycSubjectType $subjectType = KycSubjectType::Individual,
    ): HasOne {
        return $this->hasOne(KycVerification::class)
            ->ofMany(
                ['id' => 'max'],
                function (Builder $query) use ($subjectType): void {
                    $query->where('subject_type', $subjectType->value);
                },
            );
    }

    public function hasCurrentKycVerification(
        KycSubjectType $subjectType = KycSubjectType::Individual,
    ): bool {
        return $this->kycVerifications()
            ->where('subject_type', $subjectType->value)
            ->where('status', KycVerificationStatus::Approved->value)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->exists();
    }

    public function p2pMerchant(): HasOne
    {
        return $this->hasOne(P2pMerchant::class);
    }

    public function freelancerProfile(): HasOne
    {
        return $this->hasOne(FreelancerProfile::class);
    }

    /** @return HasOne<SellerProfile, $this> */
    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function favoriteProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_favorites')->withTimestamps();
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    public function storyViews(): HasMany
    {
        return $this->hasMany(StoryView::class);
    }

    public function marketplaceBuyerConversations(): HasMany
    {
        return $this->hasMany(MarketplaceConversation::class, 'buyer_id');
    }

    public function marketplaceSellerConversations(): HasMany
    {
        return $this->hasMany(MarketplaceConversation::class, 'seller_id');
    }

    public function marketplaceMessages(): HasMany
    {
        return $this->hasMany(MarketplaceMessage::class, 'sender_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blockedBy(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')
            ->withTimestamps();
    }

    /** @return HasMany<UserDevice, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    /** @return HasMany<UserSecurityEvent, $this> */
    public function securityEvents(): HasMany
    {
        return $this->hasMany(UserSecurityEvent::class)->orderByDesc('occurred_at');
    }

    public function blockedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocked_id', 'blocker_id')
            ->withTimestamps();
    }

    public function isBlockedFrom(User $other): bool
    {
        return $this->blocks()->where('blocked_id', $other->id)->exists()
            || $this->blockedBy()->where('blocker_id', $other->id)->exists();
    }

    public function sellerFollows(): HasMany
    {
        return $this->hasMany(SellerFollow::class);
    }

    public function followedSellerProfiles(): BelongsToMany
    {
        return $this->belongsToMany(SellerProfile::class, 'seller_follows')
            ->withTimestamps();
    }

    public function p2pAds(): HasMany
    {
        return $this->hasMany(P2pAd::class);
    }

    public function p2pBuyerOrders(): HasMany
    {
        return $this->hasMany(P2pOrder::class, 'buyer_id');
    }

    public function p2pMerchantOrders(): HasMany
    {
        return $this->hasMany(P2pOrder::class, 'merchant_id');
    }

    public function giftCardOffers(): HasMany
    {
        return $this->hasMany(GiftCardOffer::class);
    }

    public function sellerPlanSubscriptions(): HasMany
    {
        return $this->hasMany(SellerPlanSubscription::class);
    }

    public function sellerEntitlements(): HasMany
    {
        return $this->hasMany(SellerEntitlement::class);
    }

    public function sellerUsageRecords(): HasMany
    {
        return $this->hasMany(SellerUsageRecord::class);
    }

    public function sellerReviews(): HasMany
    {
        return $this->hasMany(OrderReview::class, 'seller_id');
    }

    public function orderReviews(): HasMany
    {
        return $this->hasMany(OrderReview::class, 'reviewer_id');
    }

    public function topupOrders(): HasMany
    {
        return $this->hasMany(TopupOrder::class);
    }

    public function proxyOrders(): HasMany
    {
        return $this->hasMany(ProxyOrder::class);
    }

    public function activeSellerSubscription(): ?SellerPlanSubscription
    {
        return $this->sellerPlanSubscriptions()
            ->where(function ($query) {
                $query->whereIn('status', ['trialing', 'active'])
                    ->orWhere(function ($grace) {
                        $grace->where('status', 'grace')
                            ->whereNotNull('grace_ends_at')
                            ->where('grace_ends_at', '>', now());
                    });
            })
            ->latest('id')
            ->first();
    }

    public function sellerFeature(SellerFeatureKey $feature): ?SellerEntitlement
    {
        return $this->sellerEntitlements()
            ->where('feature_key', $feature->value)
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->first();
    }

    public function sellerFeatureEnabled(SellerFeatureKey $feature): bool
    {
        $subscription = $this->activeSellerSubscription();
        $entitlement = $subscription ? $this->sellerFeature($feature) : null;

        return $entitlement?->bool_value
            || $entitlement?->is_unlimited
            || ($entitlement?->limit_value ?? 0) > 0;
    }

    public function sellerFeatureRemaining(SellerFeatureKey $feature, string $periodKey = 'lifetime'): ?int
    {
        $entitlement = $this->sellerFeature($feature);

        if (! $entitlement) {
            return 0;
        }

        if ($entitlement->is_unlimited) {
            return null;
        }

        $used = (int) $this->sellerUsageRecords()
            ->where('feature_key', $feature->value)
            ->where('period_key', $periodKey)
            ->value('used');

        return max(0, (int) $entitlement->limit_value - $used);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    public function avatarUrl(): ?string
    {
        $avatar = trim((string) ($this->avatar ?? ''));

        if ($avatar === '') {
            return null;
        }

        if (Str::startsWith($avatar, ['http://', 'https://', '/', 'data:'])) {
            return $avatar;
        }

        return Storage::disk('public')->url($avatar);
    }
}
