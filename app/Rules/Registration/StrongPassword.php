<?php

namespace App\Rules\Registration;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    /** @var array<int,string> */
    private array $personalTokens = [];

    /** @param array<int,string> $personal name, username, email: parts of these may not appear in the password */
    public function __construct(private int $min, array $personal = [])
    {
        foreach ($personal as $text) {
            $text = mb_strtolower((string) $text);
            foreach (preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
                if (mb_strlen($token) >= 4) {
                    $this->personalTokens[] = $token;
                }
            }
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('Please choose a password.'));

            return;
        }

        $length = mb_strlen($value);

        if ($length < $this->min) {
            $fail(__('Your password must be at least :min characters.', ['min' => $this->min]));

            return;
        }

        // 64 characters, and bcrypt only reads the first 72 bytes.
        if ($length > 64 || strlen($value) > 72) {
            $fail(__('Your password is too long (maximum 64 characters).'));

            return;
        }

        $hasLower = (bool) preg_match('/\p{Ll}|\p{Lo}/u', $value);
        $hasUpper = (bool) preg_match('/\p{Lu}|\p{Lo}/u', $value);
        $hasDigit = (bool) preg_match('/\d/', $value);

        if ($length < 16 && ! ($hasLower && $hasUpper && $hasDigit)) {
            $fail(__('Use upper and lower case letters and a number, or a longer passphrase of 16 or more characters.'));

            return;
        }

        $lower = mb_strtolower($value);

        if (in_array($lower, (array) config('registration.common_passwords', []), true) || preg_match('/^(.)\1+$/u', $value)) {
            $fail(__('That password is too common. Please choose a different one.'));

            return;
        }

        foreach ($this->personalTokens as $token) {
            if (str_contains($lower, $token)) {
                $fail(__('Your password must not contain your name, username or email.'));

                return;
            }
        }
    }
}