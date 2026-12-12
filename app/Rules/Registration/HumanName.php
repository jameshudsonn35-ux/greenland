<?php

namespace App\Rules\Registration;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Real-looking names only: no links, no digits, no emails, no markup. */
class HumanName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('Please enter your name.'));

            return;
        }

        $len = mb_strlen($value);
        if ($len < 2 || $len > 100) {
            $fail(__('Your name must be between 2 and 100 characters.'));

            return;
        }

        if (! preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s\'’.\-]*$/u', $value)) {
            $fail(__('Your name can contain letters, spaces, apostrophes, hyphens and dots only.'));

            return;
        }

        if (preg_match('/\b[\p{L}\p{N}\-]+\.(com|net|org|io|co|info|biz|xyz|ru|cn|top|site|online|link|click|shop|app)\b/iu', $value)
            || preg_match('/(.)\1{4,}/u', $value)) {
            $fail(__('Please enter your real name.'));
        }
    }
}