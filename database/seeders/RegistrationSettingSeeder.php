<?php

namespace Database\Seeders;

use App\Enums\SettingType;

/**
 * Registration settings. Extends SettingSeeder so it uses the same rules:
 * missing settings are created, existing values are never reset.
 */
class RegistrationSettingSeeder extends SettingSeeder
{
    /** @return array<string, array<int, array<string, mixed>>> */
    protected function definitions(): array
    {
        $text = SettingType::Text;
        $num = SettingType::Number;
        $bool = SettingType::Boolean;
        $select = SettingType::Select;

        $S = ['is_sensitive' => true];            // needs settings.edit-sensitive + a reason
        $P = ['is_public' => true];

        $d = fn (string $key, string $label, SettingType $type, mixed $value, array $extra = []) =>
            ['key' => $key, 'label' => $label, 'type' => $type, 'value' => $value] + $extra;

        $path = '/^(\/[A-Za-z0-9\-_\/]*|https:\/\/[^\s]+)$/';

        return [
            'registration' => [
                $d('registration.captcha_mode', 'Bot Check (CAPTCHA)', $select, 'required', $S + [
                    'options' => ['required' => 'Required', 'optional' => 'Optional', 'off' => 'Off'],
                    'description' => 'Required: no provider means sign-up closes in production. Keep this on.',
                ]),
                $d('registration.min_form_seconds', 'Minimum Time To Fill The Form (seconds)', $num, 4, $S + ['rules' => 'integer|min:0|max:60', 'description' => 'Faster submissions are treated as bots.']),
                $d('registration.max_form_age_minutes', 'Form Token Lifetime (minutes)', $num, 120, $S + ['rules' => 'integer|min:5|max:1440']),
                $d('registration.attempts_per_ip_per_hour', 'Attempts Per IP Per Hour', $num, 8, $S + ['rules' => 'integer|min:1|max:500']),
                $d('registration.attempts_per_subnet_per_hour', 'Attempts Per Network Block Per Hour', $num, 30, $S + ['rules' => 'integer|min:1|max:5000']),
                $d('registration.attempts_per_email_per_hour', 'Attempts Per Email Per Hour', $num, 3, $S + ['rules' => 'integer|min:1|max:100']),
                $d('registration.accounts_per_ip_per_day', 'New Accounts Per IP Per Day', $num, 3, $S + ['rules' => 'integer|min:1|max:1000']),
                $d('registration.accounts_per_subnet_per_day', 'New Accounts Per Network Block Per Day', $num, 10, $S + ['rules' => 'integer|min:1|max:10000']),
                $d('registration.global_accounts_per_hour', 'Global New Accounts Per Hour (0 = no limit)', $num, 300, $S + ['rules' => 'integer|min:0|max:100000', 'description' => 'Circuit breaker against floods.']),
                $d('registration.auto_block_after_failures', 'Auto-block After Bot-like Failures (per hour)', $num, 5, $S + ['rules' => 'integer|min:2|max:100']),
                $d('registration.auto_block_hours', 'Auto-block Duration (hours)', $num, 24, $S + ['rules' => 'integer|min:1|max:720']),
                $d('registration.block_disposable_emails', 'Block Disposable Email Domains', $bool, true, $S),
                $d('registration.require_mx_record', 'Require A Working Mail Domain', $bool, true, $S),
                $d('registration.check_breached_passwords', 'Reject Breached Passwords (production)', $bool, true, $S),
                $d('registration.collect_username', 'Ask For A Username', $bool, true),
                $d('registration.require_age_confirmation', 'Require Age Confirmation', $bool, true, $S),
                $d('registration.country_policy', 'Countries Allowed To Register', $select, 'open', $S + [
                    'options' => ['open' => 'Any active, non-blocked country', 'allowlist' => 'Only countries with registration enabled'],
                ]),
                $d('legal.terms_version', 'Terms Of Service Version', $text, '1.0', $S + ['rules' => 'string|max:30', 'description' => 'Recorded with every acceptance. Change it whenever the terms change.']),
                $d('legal.privacy_version', 'Privacy Policy Version', $text, '1.0', $S + ['rules' => 'string|max:30', 'description' => 'Recorded with every acceptance. Change it whenever the policy changes.']),
                $d('legal.terms_url', 'Terms Of Service Link', $text, '/terms', $P + ['rules' => 'string|max:300|regex:' . $path, 'description' => 'Path or https link. The page must exist.']),
                $d('legal.privacy_url', 'Privacy Policy Link', $text, '/privacy', $P + ['rules' => 'string|max:300|regex:' . $path, 'description' => 'Path or https link. The page must exist.']),
            ],
        ];
    }
}