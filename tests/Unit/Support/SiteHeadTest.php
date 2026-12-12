<?php

use App\Services\Settings\SettingsService;
use App\Support\SiteHead;
use App\Support\ThemeCss;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

uses(TestCase::class);

it('formats page titles with the seeded site name and SEO template', function (): void {
    $values = [
        'site.name' => 'Greenland',
        'seo.title_template' => '{page} — {site_name}',
    ];

    $this->mock(SettingsService::class, function (MockInterface $mock) use ($values): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);
    });

    $head = new SiteHead;

    expect($head->fullTitle('Browse services'))->toBe('Browse services — Greenland')
        ->and($head->fullTitle(null))->toBe('Greenland');
});

it('uses seeded SEO defaults and prevents indexing outside production', function (): void {
    $values = [
        'seo.default_description' => 'Marketplace description.',
        'seo.default_robots' => 'index,follow',
    ];

    $this->mock(SettingsService::class, function (MockInterface $mock) use ($values): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);
    });

    $head = new SiteHead;

    expect($head->description(null))->toBe('Marketplace description.')
        ->and($head->robots(null))->toBe('noindex,nofollow');
});

it('validates production robots, theme, and font settings', function (): void {
    $values = [
        'seo.default_robots' => 'invalid,robots',
        'theme.default_mode' => 'dark',
        'theme.allow_user_switch' => false,
        'theme.font_family' => 'Untrusted; font',
    ];

    $this->mock(SettingsService::class, function (MockInterface $mock) use ($values): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);
    });

    $this->app->detectEnvironment(fn (): string => 'production');
    $head = new SiteHead;

    expect($head->robots(null))->toBe('index,follow')
        ->and($head->defaultTheme())->toBe('dark')
        ->and($head->themeLocked())->toBeTrue()
        ->and($head->fontFamily())->toBe('Plus Jakarta Sans')
        ->and($head->fontUrl())->toContain('plus-jakarta-sans');
});

it('resolves safe image URLs and rejects unsupported schemes', function (): void {
    $values = [
        'site.logo_light' => 'logos/light.svg',
        'site.logo_dark' => 'https://cdn.example.test/logo.svg',
        'site.favicon' => 'javascript:alert(1)',
    ];

    $this->mock(SettingsService::class, function (MockInterface $mock) use ($values): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);
    });

    config(['filesystems.default' => 'public']);
    Storage::fake('public');

    $head = new SiteHead;

    expect($head->asset('site.logo_light'))->toBe(Storage::url('logos/light.svg'))
        ->and($head->asset('site.logo_dark'))->toBe('https://cdn.example.test/logo.svg')
        ->and($head->asset('site.favicon'))->toBeNull()
        ->and($head->assetUrl('//cdn.example.test/logo.svg'))->toBeNull();
});

it('does not emit invalid setting values into the generated theme CSS', function (): void {
    $this->mock(SettingsService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(
                fn (string $key, mixed $default = null): mixed => $key === 'theme.primary_color'
                    ? '</style><script>alert(1)</script>'
                    : $default
            );
    });

    expect(ThemeCss::render())
        ->not->toContain('</style>')
        ->not->toContain('<script>');
});

it('renders the shared head using the namespaced setting keys', function (): void {
    $values = [
        'site.name' => 'Greenland',
        'seo.title_template' => '{page} | {site_name}',
        'seo.default_description' => 'Marketplace description.',
        'theme.primary_color' => '#16a34a',
        'theme.background_color_dark' => '#080e18',
        'theme.default_mode' => 'light',
        'theme.allow_user_switch' => true,
        'theme.font_family' => 'system-ui',
    ];

    $this->mock(SettingsService::class, function (MockInterface $mock) use ($values): void {
        $mock->shouldReceive('public')
            ->andReturnUsing(fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);
    });

    $this->withoutVite();
    $html = view('partials.head', ['title' => 'Dashboard'])->render();

    expect($html)
        ->toContain('<title>Dashboard | Greenland</title>')
        ->toContain('name="description" content="Marketplace description."')
        ->toContain('name="robots" content="noindex,nofollow"')
        ->toContain('property="og:site_name" content="Greenland"')
        ->toContain('--primary:#16a34a;')
        ->not->toContain('@fonts');
});
