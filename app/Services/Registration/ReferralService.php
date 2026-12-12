<?php

namespace App\Services\Registration;

use App\Models\ReferralAttribution;
use App\Models\ReferralCode;
use App\Models\User;
use App\Support\Registration\RegistrationContext;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReferralService
{
    public function __construct(private RegistrationSettings $settings)
    {
    }

    public function enabled(): bool
    {
        return $this->settings->referralsEnabled();
    }

    public static function normalize(mixed $code): ?string
    {
        if (! is_string($code)) {
            return null;
        }
        $code = strtoupper(trim($code));

        return preg_match('/^[A-Z0-9]{4,20}$/', $code) ? $code : null;
    }

    public function isUsable(ReferralCode $code): bool
    {
        if (! $code->is_active) {
            return false;
        }
        if ($code->expires_at !== null && $code->expires_at->isPast()) {
            return false;
        }
        if ($code->max_uses !== null && $code->uses_count >= $code->max_uses) {
            return false;
        }

        $referrer = $code->user;

        return $referrer !== null && $referrer->status === 'active';
    }

    public function findUsable(?string $code): ?ReferralCode
    {
        $code = self::normalize($code);
        if ($code === null) {
            return null;
        }

        $row = ReferralCode::query()->with('user')->where('code', $code)->first();

        return $row && $this->isUsable($row) ? $row : null;
    }

    /** 8 characters, no look-alikes (0/O, 1/I/L). */
    public function newCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        for ($try = 0; $try < 10; $try++) {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            if (! DB::table('users')->where('referral_code', $code)->exists()
                && ! DB::table('referral_codes')->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique referral code.');
    }

    /** Records the attribution. Same-network referrals are kept but marked rejected (no reward). */
    public function attribute(User $user, ReferralCode $code, RegistrationContext $ctx, string $source): ReferralAttribution
    {
        $referrer = $code->user;
        $reason = null;

        if ($referrer->id === $user->id) {
            $reason = 'self_referral';
        } elseif ($referrer->registration_ip_hash && hash_equals((string) $referrer->registration_ip_hash, $ctx->ipHash)) {
            $reason = 'same_network';
        } elseif ($referrer->last_login_ip
            && hash_equals(\App\Support\Registration\Fingerprint::hash((string) $referrer->last_login_ip), $ctx->ipHash)) {
            $reason = 'same_network';
        }

        $attribution = ReferralAttribution::create([
            'referral_code_id' => $code->id,
            'referrer_id'      => $referrer->id,
            'referred_user_id' => $user->id,
            'source'           => $source,
            'ip_hash'          => $ctx->ipHash,
            'device_hash'      => $ctx->userAgentHash,
            'status'           => $reason ? 'rejected' : 'attributed',
            'rejection_reason' => $reason,
            'attributed_at'    => now(),
        ]);

        if (! $reason) {
            $code->increment('uses_count');
        }

        return $attribution;
    }
}