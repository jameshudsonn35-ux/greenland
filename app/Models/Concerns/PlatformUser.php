<?php

namespace App\Models\Concerns;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Platform-specific behaviour for App\Models\User.
 * Requires the User model to also use SoftDeletes and Spatie's HasRoles.
 */
trait PlatformUser
{
    public static function bootPlatformUser(): void
    {
        static::creating(function ($user): void {
            $user->account_id ??= static::uniqueValue(
                'account_id',
                fn () => 'VD-'.random_int(10000000, 99999999)
            );

            $user->referral_code ??= static::uniqueValue(
                'referral_code',
                fn () => Str::upper(Str::random(8))
            );
        });

        // A new password locks withdrawals for a while, so a hijacked session cannot cash out straight away.
        // (A silent re-hash on login after changing your hashing cost would trigger this too; that is rare.)
        static::updating(function ($user): void {
            $hours = setting_int('withdrawal_lock_hours_after_password_change', 24);

            if ($hours > 0 && $user->isDirty('password') && ! empty($user->getOriginal('password'))) {
                $user->withdrawals_locked_until = now()->addHours($hours);
            }
        });
    }

        /** A confirmed authenticator app (Fortify's columns). */
    public function hasTwoFactor(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    
    public function initializePlatformUser(): void
    {
        $this->mergeFillable([
            'account_id', 'username', 'first_name', 'last_name', 'phone', 'phone_verified_at',
            'country_code', 'date_of_birth', 'avatar', 'status', 'referral_code', 'referred_by',
            'preferred_currency', 'locale', 'timezone', 'transaction_pin', 'pin_set_at',
            'kyc_level', 'can_deposit', 'can_withdraw', 'can_trade', 'withdrawals_locked_until',
            'last_login_at', 'last_login_ip', 'registered_ip',
            'terms_accepted_at', 'terms_accepted_ip', 'terms_version', 'privacy_version', 'risk_disclosure_version',
        ]);

        $this->mergeCasts([
            'status' => UserStatus::class,
            'date_of_birth' => 'date',
            'phone_verified_at' => 'datetime',
            'transaction_pin' => 'hashed',
            'pin_set_at' => 'datetime',
            'pin_locked_until' => 'datetime',
            'withdrawals_locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'kyc_level' => 'integer',
            'can_deposit' => 'boolean',
            'can_withdraw' => 'boolean',
            'can_trade' => 'boolean',
        ]);

        $this->makeHidden(['transaction_pin']);
    }

    protected static function uniqueValue(string $column, Closure $generator): string
    {
        do {
            $value = $generator();
        } while (static::withTrashed()->where($column, $value)->exists());

        return $value;
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(static::class, 'referred_by');
    }

    public function referredUsers(): HasMany
    {
        return $this->hasMany(static::class, 'referred_by');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['admin', 'support', 'staff']);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasPin(): bool
    {
        return ! empty($this->transaction_pin);
    }

    public function withdrawalsLocked(): bool
    {
        return $this->withdrawals_locked_until !== null && $this->withdrawals_locked_until->isFuture();
    }

    public function referralLink(): string
    {
        return url('/register').'?ref='.$this->referral_code;
    }

    /** True when the user has accepted the Terms version currently published in settings. */
    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->terms_accepted_at !== null
            && $this->terms_version === (string) setting('terms_version', '1.0');
    }
}