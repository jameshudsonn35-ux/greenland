<?php

namespace App\Support\Registration;

use App\Models\Setting;

/** Typed, bounded access to the registration settings, with safe fallbacks if a setting is missing. */
final class RegistrationSettings
{
    public function enabled(): bool
    {
        return $this->bool('auth.registration_enabled', true);
    }

    public function captchaMode(): string
    {
        $mode = (string) Setting::get('registration.captcha_mode', 'required');

        return in_array($mode, ['required', 'optional', 'off'], true) ? $mode : 'required';
    }

    public function minFormSeconds(): int
    {
        return $this->int('registration.min_form_seconds', 4, 0, 60);
    }
    public function maxFormAgeMinutes(): int
    {
        return $this->int('registration.max_form_age_minutes', 120, 5, 1440);
    }
    public function attemptsPerIpPerHour(): int
    {
        return $this->int('registration.attempts_per_ip_per_hour', 8, 1, 500);
    }
    public function attemptsPerSubnetPerHour(): int
    {
        return $this->int('registration.attempts_per_subnet_per_hour', 30, 1, 5000);
    }
    public function attemptsPerEmailPerHour(): int
    {
        return $this->int('registration.attempts_per_email_per_hour', 3, 1, 100);
    }
    public function accountsPerIpPerDay(): int
    {
        return $this->int('registration.accounts_per_ip_per_day', 3, 1, 1000);
    }
    public function accountsPerSubnetPerDay(): int
    {
        return $this->int('registration.accounts_per_subnet_per_day', 10, 1, 10000);
    }
    public function globalAccountsPerHour(): int
    {
        return $this->int('registration.global_accounts_per_hour', 300, 0, 100000);
    }
    public function autoBlockAfterFailures(): int
    {
        return $this->int('registration.auto_block_after_failures', 5, 2, 100);
    }
    public function autoBlockHours(): int
    {
        return $this->int('registration.auto_block_hours', 24, 1, 720);
    }
    public function blockDisposable(): bool
    {
        return $this->bool('registration.block_disposable_emails', true);
    }
    public function requireMx(): bool
    {
        return $this->bool('registration.require_mx_record', true);
    }
    public function checkBreached(): bool
    {
        return $this->bool('registration.check_breached_passwords', true);
    }
    public function collectUsername(): bool
    {
        return $this->bool('registration.collect_username', true);
    }
    public function requireAgeConfirmation(): bool
    {
        return $this->bool('registration.require_age_confirmation', true);
    }
    public function requireTerms(): bool
    {
        return $this->bool('legal.require_terms_acceptance', true);
    }
    public function passwordMin(): int
    {
        return $this->int('auth.password_min_length', 10, 8, 40);
    }
    public function minAge(): int
    {
        return $this->int('legal.minimum_age', 18, 13, 21);
    }
    public function referralsEnabled(): bool
    {
        return $this->bool('referrals.enabled', false);
    }
    public function attributionDays(): int
    {
        return $this->int('referrals.attribution_days', 30, 1, 365);
    }

    public function countryPolicy(): string
    {
        return Setting::get('registration.country_policy', 'open') === 'allowlist' ? 'allowlist' : 'open';
    }

    public function termsVersion(): string
    {
        return (string) Setting::get('legal.terms_version', '1.0');
    }
    public function privacyVersion(): string
    {
        return (string) Setting::get('legal.privacy_version', '1.0');
    }
    public function termsUrl(): string
    {
        return (string) Setting::get('legal.terms_url', '/terms');
    }
    public function privacyUrl(): string
    {
        return (string) Setting::get('legal.privacy_url', '/privacy');
    }

    /** @return array<int,string> */
    public function notificationCategories(): array
    {
        $list = Setting::get('notifications.categories', ['orders', 'wallet', 'messages', 'merchant', 'security', 'promo']);

        return array_values(array_filter(
            is_array($list) ? $list : [],
            fn($c) => is_string($c) && preg_match('/^[a-z_]{2,40}$/', $c)
        ));
    }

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