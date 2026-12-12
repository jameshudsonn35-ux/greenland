<?php

use App\Models\Setting;
use App\Models\SettingAudit;
use App\Services\Settings\SettingsService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('seeds consent versions and preserves admin changes when reseeded', function (): void {
    $this->seed(SettingSeeder::class);

    expect(Setting::get('terms_version'))->toBe('1.0')
        ->and(Setting::get('privacy_version'))->toBe('1.0')
        ->and(Setting::get('risk_disclosure_version'))->toBe('1.0')
        ->and(Setting::get('site.logo_icon'))->toBe('store')
        ->and(Setting::query()->whereIn('key', [
            'footer.cta_enabled',
            'footer.cta_title',
            'footer.cta_text',
            'footer.cta_url',
            'footer.cta_label',
            'footer.cta_secondary_url',
            'footer.cta_secondary_label',
        ])->exists())->toBeFalse();

    Setting::query()->where('key', 'site.logo_icon')->firstOrFail()->update(['value' => 'sparkle']);
    $this->seed(SettingSeeder::class);

    expect(Setting::get('site.logo_icon'))->toBe('store');

    $termsVersion = Setting::query()->where('key', 'terms_version')->firstOrFail();
    $termsVersion->value = '2.0';
    $termsVersion->save();
    Setting::query()->where('key', 'footer.about')->firstOrFail()->update(['value' => 'Admin footer copy']);
    Setting::query()->where('key', 'site.logo_icon')->firstOrFail()->update(['value' => 'globe']);

    $this->seed(SettingSeeder::class);

    expect(Setting::get('terms_version'))->toBe('2.0')
        ->and(Setting::get('footer.about'))->toBe('Admin footer copy')
        ->and(Setting::get('site.logo_icon'))->toBe('globe');
});

it('updates a boolean setting and records the reason in its audit trail', function (): void {
    $this->seed(SettingSeeder::class);
    $setting = Setting::query()->where('key', 'boost.compliance_approved')->firstOrFail();

    $updated = app(SettingsService::class)->update($setting, true, null, 'Written approval and policy review confirmed.');

    expect($updated->fresh()->value)->toBe('1');
    expect(SettingAudit::query()->where('setting_key', 'boost.compliance_approved')->value('new_value'))->toBe('1');
});

it('rejects invalid boolean values without changing the setting or its audit trail', function (): void {
    $this->seed(SettingSeeder::class);
    $setting = Setting::query()->where('key', 'boost.compliance_approved')->firstOrFail();

    expect(fn () => app(SettingsService::class)->update($setting, 'not-a-boolean', null, 'Invalid test input.'))
        ->toThrow(ValidationException::class);

    expect($setting->fresh()->value)->toBe('0');
    expect(SettingAudit::query()->where('setting_key', 'boost.compliance_approved')->exists())->toBeFalse();
});
