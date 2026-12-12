<?php

namespace App\Rules\Registration;

use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class ValidEmailAddress implements ValidationRule
{
    /** Pass the user's id when a signed-in user changes their email (profile page). */
    public function __construct(private ?int $ignoreUserId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $settings = app(RegistrationSettings::class);

        if (! is_string($value)) {
            $fail(__('Please enter a valid email address.'));

            return;
        }

        $email = EmailPolicy::normalize($value);
        $domain = EmailPolicy::domain($email);
        $local = substr($email, 0, max(0, (int) strrpos($email, '@')));

        $shapeOk = strlen($email) <= 190
            && preg_match('/^[\x21-\x7E]+$/', $email)                       // printable ASCII only (no look-alike letters)
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && strlen($local) <= 64
            && preg_match('/\.(xn--[a-z0-9\-]{2,59}|[a-z]{2,24})$/', $domain);

        if (! $shapeOk) {
            $fail(__('Please enter a valid email address.'));

            return;
        }

        if ($settings->blockDisposable() && EmailPolicy::isBlockedDomain($domain)) {
            $fail(__('Please use a permanent email address. Temporary email services are not accepted.'));

            return;
        }

        if ($settings->requireMx() && ! EmailPolicy::canReceiveMail($domain)) {
            $fail(__('We could not find a mail server for that email domain. Please check the address.'));

            return;
        }

        $canonical = EmailPolicy::canonical($email);

        $taken = DB::table('users')                                         // raw table: includes soft-deleted users
            ->where(fn ($q) => $q->where('email', $email)->orWhere('email_canonical', $canonical))
            ->when($this->ignoreUserId, fn ($q) => $q->where('id', '!=', $this->ignoreUserId))
            ->exists();

        if ($taken) {
            $fail(__('This email address is already registered.'));
        }
    }
}