<?php

namespace App\Services\Login;

use App\Models\LoginAttempt;
use App\Support\Registration\Fingerprint;
use App\Support\Registration\RegistrationContext;
use Throwable;

class LoginAttemptLog
{
    /** Logging must never be able to break a sign-in. */
    public function record(
        RegistrationContext $ctx,
        string $outcome,
        ?string $reason = null,
        ?string $email = null,
        ?int $userId = null,
        ?string $captchaProvider = null,
    ): void {
        try {
            LoginAttempt::create([
                'user_id'          => $userId,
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
}