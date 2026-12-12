<?php

namespace Database\Seeders;

use App\Enums\SettingType;

/** Login settings. Same rules as SettingSeeder: missing settings are created, existing values are never reset. */
class LoginSettingSeeder extends SettingSeeder
{
    /** @return array<string, array<int, array<string, mixed>>> */
    protected function definitions(): array
    {
        $num = SettingType::Number;
        $bool = SettingType::Boolean;
        $select = SettingType::Select;

        $S = ['is_sensitive' => true];

        $d = fn (string $key, string $label, SettingType $type, mixed $value, array $extra = []) =>
            ['key' => $key, 'label' => $label, 'type' => $type, 'value' => $value] + $extra;

        return [
            'login' => [
                $d('login.captcha_mode', 'Login Bot Check (CAPTCHA)', $select, 'adaptive', $S + [
                    'options' => ['adaptive' => 'Only after failed attempts', 'always' => 'Always', 'off' => 'Off'],
                    'description' => 'Adaptive shows the check only after repeated failures, so normal users never see it.',
                ]),
                $d('login.captcha_after_failures', 'Show CAPTCHA After Failures', $num, 3, $S + ['rules' => 'integer|min:1|max:20']),
                $d('login.min_form_seconds', 'Minimum Time To Submit The Login Form (seconds)', $num, 1, $S + ['rules' => 'integer|min:0|max:10', 'description' => 'Keep low: password managers fill the form instantly.']),
                $d('login.max_form_age_minutes', 'Login Form Token Lifetime (minutes)', $num, 240, $S + ['rules' => 'integer|min:5|max:1440']),
                $d('login.attempts_per_ip_per_minute', 'Login Attempts Per IP Per Minute', $num, 30, $S + ['rules' => 'integer|min:5|max:1000', 'description' => 'Counts every attempt. Keep generous: offices and schools share one IP.']),
                $d('login.failures_per_ip_per_hour', 'Failed Logins Per IP Per Hour', $num, 40, $S + ['rules' => 'integer|min:5|max:10000']),
                $d('login.failures_per_subnet_per_hour', 'Failed Logins Per Network Block Per Hour', $num, 200, $S + ['rules' => 'integer|min:10|max:100000']),
                $d('login.failures_per_email_per_hour', 'Failed Logins Per Email Per Hour', $num, 30, $S + ['rules' => 'integer|min:5|max:1000']),
                $d('login.lockout_progressive', 'Lock Accounts For Longer On Repeat Lockouts', $bool, true, $S),
                $d('login.notify_on_lockout', 'Email The Owner When Their Account Is Locked', $bool, true, $S),
                $d('login.allow_remember_me', 'Allow "Remember Me"', $bool, true, $S),
            ],
        ];
    }
}