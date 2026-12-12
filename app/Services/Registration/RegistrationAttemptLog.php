<?php

namespace App\Services\Registration;

use App\Models\RegistrationAttempt;
use App\Models\RegistrationBlock;
use App\Support\Registration\Fingerprint;
use App\Support\Registration\RegistrationContext;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class RegistrationAttemptLog
{
    public function __construct(private RegistrationSettings $settings)
    {
    }

    /** Logging must never be able to break a registration. */
    public function record(RegistrationContext $ctx, string $outcome, ?string $reason = null, ?string $email = null, ?string $captchaProvider = null): void
    {
        try {
            RegistrationAttempt::create([
                'ip_hash'          => $ctx->ipHash,
                'subnet_hash'      => $ctx->subnetHash,
                'email_hash'       => filled($email) ? Fingerprint::hash((string) $email) : null,
                'outcome'          => $outcome,
                'reason'           => $reason,
                'captcha_provider' => $captchaProvider,
                'country_hint'     => $ctx->countryHint,
                'user_agent_hash'  => $ctx->userAgentHash,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function isBlocked(RegistrationContext $ctx): bool
    {
        try {
            return RegistrationBlock::query()->active()->where(function ($q) use ($ctx) {
                $q->where(fn ($w) => $w->where('kind', 'ip_hash')->where('value', $ctx->ipHash))
                    ->orWhere(fn ($w) => $w->where('kind', 'subnet_hash')->where('value', $ctx->subnetHash));
            })->exists();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Bot-like failure: count it, and ban the IP for a while after too many. */
    public function registerFailure(RegistrationContext $ctx): void
    {
        $key = 'reg:fail:' . $ctx->ipHash;
        RateLimiter::hit($key, 3600);

        if (RateLimiter::attempts($key) >= $this->settings->autoBlockAfterFailures()) {
            try {
                RegistrationBlock::updateOrCreate(
                    ['kind' => 'ip_hash', 'value' => $ctx->ipHash],
                    [
                        'reason'     => 'automatic: repeated bot-like sign-up attempts',
                        'source'     => 'auto',
                        'expires_at' => now()->addHours($this->settings->autoBlockHours()),
                    ]
                );
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}