<?php

namespace App\Services\Settings;

use App\Enums\SettingType;
use App\Models\Admin;
use App\Models\Setting;
use App\Models\SettingAudit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SettingsService
{
    public const PERMISSION_EDIT = 'settings.edit';

    public const PERMISSION_EDIT_SENSITIVE = 'settings.edit-sensitive';

    public function get(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }

    /**
     * Return a setting only when it is marked public and is not sensitive or encrypted.
     */
    public function public(string $key, mixed $default = null): mixed
    {
        $values = Setting::publicValues();

        return array_key_exists($key, $values) ? $values[$key] : $default;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if (! is_scalar($value)) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /**
     * @param  array{ip?:?string, user_agent?:?string}  $context
     *
     * @throws AuthorizationException|RuntimeException|ValidationException
     */
    public function update(Setting $setting, mixed $value, ?Admin $admin, ?string $reason = null, array $context = []): Setting
    {
        if ($setting->is_locked) {
            throw new RuntimeException("Setting [{$setting->key}] is locked and can only change through a code deployment.");
        }

        $this->authorize($setting, $admin);

        // Sensitive changes always need a written reason (blueprint: "require reasons for sensitive overrides").
        if ($setting->is_sensitive && blank($reason)) {
            throw new RuntimeException("A reason is required to change sensitive setting [{$setting->key}].");
        }

        $value = $this->validated($setting, $value);
        $new = $setting->type->serialize($value);
        $old = $setting->value;

        if ($old === $new) {
            return $setting;
        }

        DB::transaction(function () use ($setting, $new, $old, $admin, $reason, $context) {
            SettingAudit::create([
                'setting_id' => $setting->id,
                'setting_key' => $setting->key,
                'admin_id' => $admin?->id,
                'old_value' => $this->mask($setting, $old),
                'new_value' => $this->mask($setting, $new),
                'reason' => $reason,
                'ip_address' => $context['ip'] ?? null,
                'user_agent' => isset($context['user_agent']) ? mb_substr($context['user_agent'], 0, 255) : null,
            ]);

            $setting->forceFill(['value' => $new, 'updated_by' => $admin?->id])->save(); // saved event clears the cache
        });

        return $setting;
    }

    private function authorize(Setting $setting, ?Admin $admin): void
    {
        if ($admin === null) {
            // Only the console (seeders, tinker, deploy scripts) may act without an admin.
            if (! app()->runningInConsole()) {
                throw new AuthorizationException('An administrator is required to change settings.');
            }

            return;
        }

        $permission = $setting->is_sensitive ? self::PERMISSION_EDIT_SENSITIVE : self::PERMISSION_EDIT;

        if (! $admin->can($permission)) {
            throw new AuthorizationException("Missing permission [{$permission}].");
        }
    }

    private function validated(Setting $setting, mixed $value): mixed
    {
        if ($value === '') {
            $value = null;   // empty form fields mean "no value"
        }

        $rules = $setting->rules ?: $setting->type->defaultRules();
        $ruleList = ['nullable', $rules];

        if ($setting->type === SettingType::Select && is_array($setting->options)) {
            $ruleList = ['nullable', Rule::in(array_map('strval', array_keys($setting->options)))];
        }

        Validator::make(['value' => $value], ['value' => $ruleList], [], ['value' => $setting->label])->validate();

        return $value;
    }

    /** Audit rows must never contain a plaintext secret. */
    private function mask(Setting $setting, ?string $stored): ?string
    {
        return $setting->type === SettingType::Encrypted && $stored !== null ? '[encrypted]' : $stored;
    }
}
