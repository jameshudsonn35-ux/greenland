<?php

namespace App\Services\Registration;

use App\Services\Captcha\CaptchaRegistry;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\Fingerprint;
use App\Support\Registration\RegistrationContext;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Every check that must pass BEFORE the form's own validation runs.
 * Returns null when the request may continue, or a user-safe message that reveals nothing useful to a bot.
 */
class RegistrationGuard
{
    public const GENERIC = 'We could not complete your sign-up. Please refresh the page and try again.';
    public const BLOCKED = 'Sign-up is temporarily unavailable from your network. Please try again later.';

    public function __construct(
        private RegistrationSettings $settings,
        private RegistrationChallenge $challenge,
        private CaptchaRegistry $captcha,
        private RegistrationAttemptLog $log,
    ) {
    }

    public function inspect(Request $request): ?string
    {
        $s = $this->settings;
        $ctx = RegistrationContext::fromRequest($request);
        $email = EmailPolicy::normalize((string) $request->input('email', ''));

        if (! $s->enabled()) {
            return __('New registrations are paused. Please check back soon.');
        }

        if ($ctx->userAgent === '') {
            return $this->reject($ctx, $email, 'no_user_agent', true);
        }

        if ($this->log->isBlocked($ctx)) {
            $this->log->record($ctx, 'blocked', 'blocked_network', $email);

            return self::BLOCKED;
        }

        // 1. Attempt throttles. Every POST counts, successful or not.
        $throttles = [
            ['reg:ip:' . $ctx->ipHash, $s->attemptsPerIpPerHour()],
            ['reg:subnet:' . $ctx->subnetHash, $s->attemptsPerSubnetPerHour()],
        ];
        if ($email !== '') {
            $throttles[] = ['reg:email:' . Fingerprint::hash($email), $s->attemptsPerEmailPerHour()];
        }

        foreach ($throttles as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $this->log->record($ctx, 'blocked', 'rate_limited', $email);
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                return __('Too many sign-up attempts. Please wait :minutes minute(s) and try again.', ['minutes' => $minutes]);
            }
        }
        foreach ($throttles as [$key]) {
            RateLimiter::hit($key, 3600);
        }

        // 2. Honeypot: real people never see this field.
        if (trim((string) $request->input((string) config('registration.honeypot_field'), '')) !== '') {
            return $this->reject($ctx, $email, 'honeypot', true);
        }

        // 3. Single-use form token + minimum fill time.
        $result = $this->challenge->consume($request->input((string) config('registration.challenge_field')));
        if (! $result['ok']) {
            if ($result['reason'] === 'expired') {
                $this->log->record($ctx, 'rejected', 'expired', $email);

                return __('This page was open for a long time. Please try again.');
            }

            return $this->reject($ctx, $email, (string) $result['reason'], true);
        }

        // 4. CAPTCHA (always verified by the provider that issued this form).
        if ($this->settings->captchaMode() !== 'off') {
            $provider = $result['provider'] ? $this->captcha->find((string) $result['provider']) : null;

            if ($provider && $provider->isConfigured()) {
                $verdict = $provider->verify((string) $request->input($provider->responseField(), ''), $ctx->ip);

                if (! $verdict->success) {
                    $this->log->record($ctx, $verdict->unavailable ? 'error' : 'rejected',
                        $verdict->unavailable ? 'captcha_unavailable' : 'captcha_failed', $email, $provider->slug());

                    if ($verdict->unavailable) {
                        return __('The verification service is not responding. Please try again in a moment.');
                    }

                    $this->log->registerFailure($ctx);

                    return __('We could not confirm you are human. Please try again.');
                }
            } elseif ($this->settings->captchaMode() === 'required' && ! $this->captcha->bypassed()) {
                $this->log->record($ctx, 'error', 'captcha_not_configured', $email);

                return __('Sign-up is temporarily unavailable. Please try again later.');
            }
        }

        // 5. Account-creation caps (persistent, based on real accounts).
        $since = now()->subDay();
        if (DB::table('users')->where('registration_ip_hash', $ctx->ipHash)->where('created_at', '>=', $since)->count() >= $s->accountsPerIpPerDay()) {
            return $this->limited($ctx, $email, 'accounts_per_ip');
        }
        if (DB::table('users')->where('registration_subnet_hash', $ctx->subnetHash)->where('created_at', '>=', $since)->count() >= $s->accountsPerSubnetPerDay()) {
            return $this->limited($ctx, $email, 'accounts_per_subnet');
        }
        $global = $s->globalAccountsPerHour();
        if ($global > 0 && DB::table('users')->where('created_at', '>=', now()->subHour())->count() >= $global) {
            return $this->limited($ctx, $email, 'global_cap', __('Sign-ups are very busy right now. Please try again in a little while.'));
        }

        return null;
    }

    private function reject(RegistrationContext $ctx, string $email, string $reason, bool $botLike): string
    {
        $this->log->record($ctx, 'rejected', $reason, $email);
        if ($botLike) {
            $this->log->registerFailure($ctx);
        }

        return self::GENERIC;
    }

    private function limited(RegistrationContext $ctx, string $email, string $reason, ?string $message = null): string
    {
        $this->log->record($ctx, 'blocked', $reason, $email);

        return $message ?? __('Too many accounts have been created from your network recently. Please try again tomorrow or contact support.');
    }
}