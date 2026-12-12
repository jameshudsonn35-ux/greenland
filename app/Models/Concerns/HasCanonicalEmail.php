<?php

namespace App\Models\Concerns;

use App\Support\Registration\EmailPolicy;

/** Keeps users.email lower-case and users.email_canonical in sync on every save. */
trait HasCanonicalEmail
{
    protected static function bootHasCanonicalEmail(): void
    {
        static::saving(function ($user) {
            if (filled($user->email) && ($user->isDirty('email') || blank($user->email_canonical))) {
                $user->email = EmailPolicy::normalize((string) $user->email);
                $user->email_canonical = EmailPolicy::canonical($user->email);
            }
        });
    }
}