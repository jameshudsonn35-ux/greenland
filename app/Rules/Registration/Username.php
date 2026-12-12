<?php

namespace App\Rules\Registration;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class Username implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $message = __('That username is not available. Use 3 to 30 letters, numbers or underscores, starting with a letter.');

        if (! is_string($value)
            || ! preg_match('/^[a-z][a-z0-9_]{2,29}$/', $value)
            || str_contains($value, '__')
            || str_ends_with($value, '_')) {
            $fail($message);

            return;
        }

        if (in_array($value, (array) config('registration.reserved_usernames', []), true)) {
            $fail($message);

            return;
        }

        foreach ((array) config('registration.reserved_fragments', []) as $fragment) {
            if (str_contains($value, $fragment)) {
                $fail($message);

                return;
            }
        }

        if (DB::table('users')->where('username', $value)->exists()) {
            $fail($message);
        }
    }
}