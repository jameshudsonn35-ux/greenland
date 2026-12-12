<?php

namespace App\Services\Login;

use App\Support\Login\LoginSettings;
use Illuminate\Support\Str;

/** Single-use, session-bound token for the login form. */
class LoginChallenge
{
    private const KEY = 'login.challenges';

    public function __construct(private LoginSettings $settings)
    {
    }

    /** @param ?string $provider slug of the CAPTCHA widget shown with this form, if any */
    public function issue(?string $provider = null): string
    {
        $token = Str::random(48);
        $now = now()->timestamp;
        $maxAge = $this->settings->maxFormAgeMinutes() * 60;

        $all = array_filter(
            (array) session(self::KEY, []),
            fn ($entry) => is_array($entry) && ($now - (int) ($entry['at'] ?? 0)) <= $maxAge
        );

        $all[hash('sha256', $token)] = ['at' => $now, 'provider' => $provider];

        session([self::KEY => array_slice($all, -5, null, true)]);   // at most 5 open tabs

        return $token;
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