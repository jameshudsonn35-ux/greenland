<?php

namespace App\Services\Login;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Plugged into Fortify::authenticateUsing(). Fortify may call it twice per login
 * (two-factor check, then the real login), so the result is remembered per request.
 */
class LoginAuthenticator
{
    public function __construct(private LoginThrottle $throttle, private LoginAttemptLog $log) {}

    public function authenticate(Request $request): ?User
    {
        if ($request->attributes->has('login.user')) {
            return $request->attributes->get('login.user') ?: null;
        }

        $user = $this->check($request);
        $request->attributes->set('login.user', $user ?? false);

        return $user;
    }

    private function check(Request $request): ?User
    {
        $ctx = RegistrationContext::fromRequest($request);

        $rawEmail = $request->input('email');
        $rawPassword = $request->input('password');
        $email = is_string($rawEmail) ? EmailPolicy::normalize($rawEmail) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';

        $valid = $email !== ''
            && $password !== ''
            && strlen($email) <= (int) config('login.max_email_length', 190)
            && strlen($password) <= (int) config('login.max_password_length', 256);

        $user = $valid ? User::query()->where('email', $email)->first() : null;
        $locked = $user !== null && $user->locked_until !== null && now()->lt(Carbon::parse($user->locked_until));

        // Unknown or locked: still do one password hash, so the response time reveals nothing.
        if (! $valid || $user === null || $locked) {
            Hash::check($password, $this->dummyHash());

            if ($locked) {
                $this->log->record($ctx, 'blocked', 'locked', $email, $user->id);
            } else {
                $this->throttle->recordFailure($ctx, $email);
                $this->log->record($ctx, 'failed', $user === null ? 'unknown_user' : 'invalid_input', $email);
            }

            return null;
        }

        if (! Hash::check($password, (string) $user->password)) {
            $this->throttle->recordFailure($ctx, $email);
            $this->log->record($ctx, 'failed', 'wrong_password', $email, $user->id);

            if ($this->throttle->lockThresholdReached($email)) {
                $this->throttle->lock($user, $email);
                $this->log->record($ctx, 'blocked', 'account_locked', $email, $user->id);
            }

            return null;
        }

        // Correct password. Only now is it safe to say anything about the account's status.
        $status = UserStatus::tryFrom(strtolower(trim((string) $user->status)));

        if ($status !== UserStatus::Active) {
            $this->log->record($ctx, 'blocked', 'account_'.($status?->value ?? 'unknown'), $email, $user->id);

            throw ValidationException::withMessages([
                'email' => match ($status) {
                    UserStatus::Banned => __('This account has been closed. Please contact support.'),
                    UserStatus::Suspended => __('Your account is suspended. Please contact support.'),
                    default => __('Your account cannot access this area.'),
                },
            ]);
        }

        if (Hash::needsRehash((string) $user->password)) {
            $user->forceFill(['password' => Hash::make($password)])->saveQuietly();
        }

        return $user;
    }

    /** A real hash made with the app's own settings, created once and cached. */
    private function dummyHash(): string
    {
        return Cache::rememberForever('auth.dummy_hash', fn () => Hash::make(Str::random(40)));
    }
}
