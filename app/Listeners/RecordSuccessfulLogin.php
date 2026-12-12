<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Login\LoginAttemptLog;
use App\Services\Login\LoginThrottle;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use Illuminate\Auth\Events\Login;

/** Runs after EVERY real sign-in (password, two-factor or passkey) for customers. */
class RecordSuccessfulLogin
{
    public function __construct(private LoginThrottle $throttle, private LoginAttemptLog $log)
    {
    }

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || $event->guard !== 'web') {
            return;
        }

        $request = request();
        $ctx = RegistrationContext::fromRequest($request);

        $event->user->forceFill([
            'last_login_at'         => now(),
            'last_login_ip'         => $ctx->ip,
            'failed_login_attempts' => 0,
            'locked_until'          => null,
        ])->saveQuietly();

        $this->throttle->clearForEmail(EmailPolicy::normalize((string) $event->user->email));
        $this->log->record($ctx, 'success', null, (string) $event->user->email, $event->user->id);
    }
}