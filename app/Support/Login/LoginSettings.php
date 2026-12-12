<?php

namespace App\Support\Login;

use App\Models\Setting;

/** Typed, bounded access to the login settings, with safe fallbacks if a setting is missing. */
final class LoginSettings
{
    public function captchaMode(): string
    {
        $mode = (string) Setting::get('login.captcha_mode', 'adaptive');

        return in_array($mode, ['adaptive', 'always', 'off'], true) ? $mode : 'adaptive';
    }

    public function captchaAfterFailures(): int { return $this->int('login.captcha_after_failures', 3, 1, 20); }
    public function minFormSeconds(): int { return $this->int('login.min_form_seconds', 1, 0, 10); }
    public function maxFormAgeMinutes(): int { return $this->int('login.max_form_age_minutes', 240, 5, 1440); }
    public function attemptsPerIpPerMinute(): int { return $this->int('login.attempts_per_ip_per_minute', 30, 5, 1000); }
    public function failuresPerIpPerHour(): int { return $this->int('login.failures_per_ip_per_hour', 40, 5, 10000); }
    public function failuresPerSubnetPerHour(): int { return $this->int('login.failures_per_subnet_per_hour', 200, 10, 100000); }
    public function failuresPerEmailPerHour(): int { return $this->int('login.failures_per_email_per_hour', 30, 5, 1000); }

    // Existing settings from the main SettingSeeder.
    public function lockThreshold(): int { return $this->int('auth.max_login_attempts', 5, 3, 20); }
    public function lockMinutes(): int { return $this->int('auth.lockout_minutes', 15, 1, 1440); }

    public function progressiveLock(): bool { return $this->bool('login.lockout_progressive', true); }
    public function notifyOnLock(): bool { return $this->bool('login.notify_on_lockout', true); }
    public function allowRemember(): bool { return $this->bool('login.allow_remember_me', true); }

    private function int(string $key, int $default, int $min, int $max): int
    {
        $value = Setting::get($key, $default);

        return max($min, min($max, is_numeric($value) ? (int) $value : $default));
    }

    private function bool(string $key, bool $default): bool
    {
        $value = Setting::get($key, null);

        return $value === null ? $default : (bool) $value;
    }
}