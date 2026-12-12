<?php

namespace App\Services\Withdrawals;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Re-asks for the password before money or payout accounts change, and locks out guessing. */
final class StepUpPassword
{
    private const MAX_WRONG = 5;

    private const LOCK_SECONDS = 900;

    /** @throws WithdrawalException */
    public function check(User $user, string $password): void
    {
        $key = 'stepup:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_WRONG)) {
            throw WithdrawalException::message(__('Too many incorrect passwords. Please try again in :m minutes.', ['m' => max(1, (int) ceil(RateLimiter::availableIn($key) / 60))]));
        }

        if ($password === '' || ! Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);

            throw WithdrawalException::message(__('The password you entered is not correct.'));
        }

        RateLimiter::clear($key);
    }
}