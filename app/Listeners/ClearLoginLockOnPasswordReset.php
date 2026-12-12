<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Login\LoginThrottle;
use App\Support\Registration\EmailPolicy;
use Illuminate\Auth\Events\PasswordReset;

/** Resetting a password proves control of the inbox, so it lifts any temporary lock. */
class ClearLoginLockOnPasswordReset
{
    public function __construct(private LoginThrottle $throttle)
    {
    }

    public function handle(PasswordReset $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->saveQuietly();

        $this->throttle->clearForEmail(EmailPolicy::normalize((string) $event->user->email));
    }
}