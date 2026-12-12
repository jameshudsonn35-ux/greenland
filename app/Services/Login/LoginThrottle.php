<?php

namespace App\Services\Login;

use App\Models\User;
use App\Notifications\AccountTemporarilyLocked;
use App\Support\Login\LoginSettings;
use App\Support\Registration\Fingerprint;
use App\Support\Registration\RegistrationContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** All the login counters, in one place. Uses the cache; the database only stores the account lock itself. */
class LoginThrottle
{
    private const HOUR = 3600;
    private const LOCK_WINDOW = 900;      // wrong passwords within 15 minutes count toward an account lock

    public function __construct(private LoginSettings $settings)
    {
    }

    private function ipKey(RegistrationContext $ctx): string { return 'login:f:ip:' . $ctx->ipHash; }
    private function subnetKey(RegistrationContext $ctx): string { return 'login:f:net:' . $ctx->subnetHash; }
    private function emailKey(string $email): string { return 'login:f:em:' . Fingerprint::hash($email); }
    private function lockKey(string $email): string { return 'login:l:em:' . Fingerprint::hash($email); }

    /** Pre-auth burst limit (every attempt counts). Returns seconds to wait, or null if allowed. */
    public function burstExceeded(RegistrationContext $ctx): ?int
    {
        $key = 'login:b:' . $ctx->ipHash;

        if (RateLimiter::tooManyAttempts($key, $this->settings->attemptsPerIpPerMinute())) {
            return RateLimiter::availableIn($key);
        }

        RateLimiter::hit($key, 60);

        return null;
    }

    /** Hourly ceilings on FAILED attempts. */
    public function ceilingReached(RegistrationContext $ctx, string $email): bool
    {
        if (RateLimiter::attempts($this->ipKey($ctx)) >= $this->settings->failuresPerIpPerHour()) {
            return true;
        }
        if (RateLimiter::attempts($this->subnetKey($ctx)) >= $this->settings->failuresPerSubnetPerHour()) {
            return true;
        }

        return $email !== '' && RateLimiter::attempts($this->emailKey($email)) >= $this->settings->failuresPerEmailPerHour();
    }

    public function failureCount(RegistrationContext $ctx, string $email): int
    {
        return max(
            RateLimiter::attempts($this->ipKey($ctx)),
            $email !== '' ? RateLimiter::attempts($this->emailKey($email)) : 0
        );
    }

    public function captchaRequired(RegistrationContext $ctx, string $email): bool
    {
        return match ($this->settings->captchaMode()) {
            'always' => true,
            'adaptive' => $this->failureCount($ctx, $email) >= $this->settings->captchaAfterFailures(),
            default => false,
        };
    }

    /** A bot-style rejection. It counts against the network only, NEVER against an account (that would let anyone lock a victim out). */
    public function recordBotFailure(RegistrationContext $ctx): void
    {
        RateLimiter::hit($this->ipKey($ctx), self::HOUR);
        RateLimiter::hit($this->subnetKey($ctx), self::HOUR);
    }

    /** A real wrong-password (or unknown-email) attempt. */
    public function recordFailure(RegistrationContext $ctx, string $email): void
    {
        $this->recordBotFailure($ctx);

        if ($email !== '') {
            RateLimiter::hit($this->emailKey($email), self::HOUR);
            RateLimiter::hit($this->lockKey($email), self::LOCK_WINDOW);
        }
    }

    public function lockThresholdReached(string $email): bool
    {
        return $email !== '' && RateLimiter::attempts($this->lockKey($email)) >= $this->settings->lockThreshold();
    }

    /** Locks the account for a while (longer on repeat lockouts) and tells the owner. Returns the minutes. */
    public function lock(User $user, string $email): int
    {
        $base = $this->settings->lockMinutes();
        $times = RateLimiter::hit('login:lockcount:' . $user->id, 86400);        // returns the new count
        $minutes = $this->settings->progressiveLock()
            ? (int) min(1440, $base * (2 ** max(0, $times - 1)))
            : $base;

        $until = now()->addMinutes($minutes);

        DB::table('users')->where('id', $user->id)->update([
            'locked_until'          => $until,
            'failed_login_attempts' => $this->settings->lockThreshold(),
        ]);

        RateLimiter::clear($this->lockKey($email));                              // counting restarts after the lock

        if ($this->settings->notifyOnLock() && Cache::add('login:lockmail:' . $user->id, 1, 300)) {
            try {
                $user->notify(new AccountTemporarilyLocked($until));
            } catch (Throwable $e) {
                report($e);                                                      // a mail problem must not break the login flow
            }
        }

        return $minutes;
    }

    /** After a real successful sign-in or a password reset. IP counters are deliberately NOT cleared. */
    public function clearForEmail(string $email): void
    {
        if ($email === '') {
            return;
        }

        RateLimiter::clear($this->emailKey($email));
        RateLimiter::clear($this->lockKey($email));
    }
}