<?php

use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Route;
use Mockery\MockInterface;
use Tests\TestCase;

uses(TestCase::class);

it('uses the setting value before consulting config', function (): void {
    config(['settings.site.name' => 'Configured name']);

    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->expects('get')
            ->with('site.name')
            ->andReturn('Seeded default');
    });

    expect(setting('site.name'))->toBe('Seeded default');
});

it('uses the setting config when no row default or explicit fallback exists', function (): void {
    config(['settings.site.name' => 'Configured name']);

    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->expects('get')
            ->with('site.name')
            ->andReturn(null);
    });

    expect(setting('site.name'))->toBe('Configured name');
});

it('uses an explicit fallback when the setting has no value or seeded default', function (): void {
    config(['app.name' => 'Greenland app']);

    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->expects('get')
            ->with('site.name')
            ->andReturn(null);
    });

    expect(setting('site.name', config('app.name')))->toBe('Greenland app');
});

it('passes public setting fallbacks to the settings service', function (): void {
    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->expects('public')
            ->with('site_name', 'Fallback name')
            ->andReturn('Public name');
    });

    expect(setting_public('site_name', 'Fallback name'))->toBe('Public name');
});

it('uses the setting config as the boolean fallback when no explicit fallback is supplied', function (): void {
    config(['settings.features.checkout_enabled' => true]);

    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->expects('boolean')
            ->with('features.checkout_enabled', true)
            ->andReturn(true);
    });

    expect(setting_bool('features.checkout_enabled'))->toBeTrue();
});

it('returns a fallback for an unknown named route', function (): void {
    expect(saferoute('route.that.does.not.exist'))->toBe('#');
});

it('wraps scalar parameters when generating an existing route URL', function (): void {
    Route::get('/helper/{id}', fn (): string => 'ok')->name('support.helpers.show');
    Route::getRoutes()->refreshNameLookups();

    expect(saferoute('support.helpers.show', 42, false))->toBe('/helper/42');
});

it('parses boolean setting values and uses the fallback for invalid values', function (): void {
    $settings = new class(['features.enabled' => 'yes', 'features.invalid' => 'sometimes']) extends SettingsService
    {
        /** @param array<string, mixed> $values */
        public function __construct(private array $values) {}

        public function get(string $key, mixed $default = null): mixed
        {
            return array_key_exists($key, $this->values) ? $this->values[$key] : $default;
        }
    };

    expect($settings->boolean('features.enabled'))->toBeTrue()
        ->and($settings->boolean('features.invalid', true))->toBeTrue();
});
