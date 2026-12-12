<?php

namespace App\Services\Registration;

use App\Services\Captcha\CaptchaRegistry;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Support\Str;

/**
 * A single-use, session-bound form token. Bots that never loaded the page, replay an old
 * token, or submit faster than a human can read, fail here.
 */
class RegistrationChallenge
{
    private const KEY = 'registration.challenges';

    public function __construct(private RegistrationSettings $settings, private CaptchaRegistry $captcha)
    {
    }

    /** @return array{token:string, provider:?string} */
    public function issue(): array
    {
        $token = Str::random(48);
        $now = now()->timestamp;
        $maxAge = $this->settings->maxFormAgeMinutes() * 60;

        $all = array_filter(
            (array) session(self::KEY, []),
            fn ($entry) => is_array($entry) && ($now - (int) ($entry['at'] ?? 0)) <= $maxAge
        );

        $provider = $this->captcha->active()?->slug();
        $all[hash('sha256', $token)] = ['at' => $now, 'provider' => $provider];

        session([self::KEY => array_slice($all, -5, null, true)]);   // at most 5 open tabs

        return ['token' => $token, 'provider' => $provider];
    }

    /** @return array{ok:bool, reason:?string, provider:?string} */
    public function consume(mixed $token): array
    {
        if (! is_string($token) || $token === '' || strlen($token) > 200) {
            return ['ok' => false, 'reason' => 'missing_challenge', 'provider' => null];
        }

        $all = (array) session(self::KEY, []);
        $key = hash('sha256', $token);
        $entry = $all[$key] ?? null;

        if (! is_array($entry)) {
            return ['ok' => false, 'reason' => 'unknown_challenge', 'provider' => null];
        }

        unset($all[$key]);                                   // single use, whatever happens next
        session([self::KEY => $all]);

        $age = now()->timestamp - (int) $entry['at'];

        if ($age < $this->settings->minFormSeconds()) {
            return ['ok' => false, 'reason' => 'too_fast', 'provider' => null];
        }
        if ($age > $this->settings->maxFormAgeMinutes() * 60) {
            return ['ok' => false, 'reason' => 'expired', 'provider' => null];
        }

        return ['ok' => true, 'reason' => null, 'provider' => $entry['provider'] ?? null];
    }
}