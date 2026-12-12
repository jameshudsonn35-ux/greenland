<?php

namespace App\Services\Login;

use App\Services\Captcha\CaptchaRegistry;
use App\Support\Login\LoginSettings;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use Illuminate\Http\Request;

/**
 * Every check that runs BEFORE the password is looked at.
 * Returns null when the request may continue, or a user-safe message that gives an attacker nothing to learn from.
 */
class LoginGuard
{
    public const GENERIC = 'We could not sign you in. Please refresh the page and try again.';

    public function __construct(
        private LoginSettings $settings,
        private LoginChallenge $challenge,
        private LoginThrottle $throttle,
        private LoginAttemptLog $log,
        private CaptchaRegistry $captcha,
    ) {
    }

    public function inspect(Request $request): ?string
    {
        $ctx = RegistrationContext::fromRequest($request);
        $rawEmail = $request->input('email');
        $email = is_string($rawEmail) ? EmailPolicy::normalize($rawEmail) : '';

        if ($ctx->userAgent === '') {
            $this->throttle->recordBotFailure($ctx);
            $this->log->record($ctx, 'blocked', 'no_user_agent', $email);

            return self::GENERIC;
        }

        // 1. Burst limit, then hourly failure ceilings.
        if (($wait = $this->throttle->burstExceeded($ctx)) !== null) {
            $this->log->record($ctx, 'blocked', 'rate_limited', $email);

            return __('Too many sign-in attempts. Please wait :seconds seconds and try again.', ['seconds' => max(1, $wait)]);
        }

        if ($this->throttle->ceilingReached($ctx, $email)) {
            $this->log->record($ctx, 'blocked', 'too_many_failures', $email);

            return __('Too many failed sign-in attempts. Please try again later, or reset your password.');
        }

        // 2. Honeypot: real people never see this field.
        if (trim((string) $request->input((string) config('login.honeypot_field'), '')) !== '') {
            $this->throttle->recordBotFailure($ctx);
            $this->log->record($ctx, 'blocked', 'honeypot', $email);

            return self::GENERIC;
        }

        // 3. Single-use form token and minimum fill time. A stale page is not an attack, so this is a soft message.
        $result = $this->challenge->consume($request->input((string) config('login.challenge_field')));
        if (! $result['ok']) {
            $this->log->record($ctx, 'blocked', (string) $result['reason'], $email);

            return __('Your sign-in page expired. Please try again.');
        }

        // 4. CAPTCHA, when required for this client (adaptive, always, or off).
        if ($this->throttle->captchaRequired($ctx, $email)) {
            $provider = $result['provider'] ? $this->captcha->find((string) $result['provider']) : null;

            if ($provider && $provider->isConfigured()) {
                $verdict = $provider->verify((string) $request->input($provider->responseField(), ''), $ctx->ip);

                if (! $verdict->success) {
                    if ($verdict->unavailable) {
                        // The provider is down. Failing closed would lock out every user, so the limits above carry on.
                        $this->log->record($ctx, 'error', 'captcha_unavailable', $email, null, $provider->slug());
                    } else {
                        $this->throttle->recordBotFailure($ctx);
                        $this->log->record($ctx, 'blocked', 'captcha_failed', $email, null, $provider->slug());
                        session()->flash('login.captcha', true);

                        return __('We could not confirm you are human. Please try again.');
                    }
                }
            } elseif ($this->captcha->active() !== null) {
                // A check is needed, but this form was shown without one (the counters changed meanwhile).
                session()->flash('login.captcha', true);
                $this->log->record($ctx, 'blocked', 'captcha_missing', $email);

                return __('Please complete the security check below, then sign in.');
            }
            // No provider configured at all: fail open. The rate limits still protect the page.
        }

        return null;
    }
}