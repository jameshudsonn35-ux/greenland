<?php

namespace App\Services\Numbers;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Per-user AND per-IP limiter for the numbers page. All buckets are checked
 * first, and counters are only incremented when every bucket allows the
 * request, so a blocked request never burns the other bucket.
 */
final class NumberRateLimiter
{
    private const DECAY_SECONDS = 60;

    /**
     * @return int|null null when the request is allowed, otherwise the seconds to wait
     */
    public function attempt(string $action, ?int $userId, ?string $ip): ?int
    {
        $buckets = [
            "numbers:{$action}:user:".($userId ?? 'guest') => $this->userLimit($action),
            "numbers:{$action}:ip:".($ip ?? 'unknown') => max(1, (int) config('numbers.limits.per_minute_ip', 150)),
        ];

        $blocked = false;
        $wait = 0;

        foreach ($buckets as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $blocked = true;
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }

        if ($blocked) {
            return max(1, $wait);
        }

        foreach (array_keys($buckets) as $key) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }

        return null;
    }

    private function userLimit(string $action): int
    {
        $key = $action === 'poll' ? 'numbers.limits.poll_per_minute_user' : 'numbers.limits.per_minute_user';

        return max(1, (int) config($key, $action === 'poll' ? 40 : 60));
    }
}