<?php

use App\Models\Setting;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

uses(RefreshDatabase::class);

it('renders the marketplace mark and configured site name when no logo is uploaded', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Greenland Marketplace']);
    $this->withoutVite();

    $html = Blade::render('<x-app-logo href="/services" />');
    $icon = Blade::render('<x-app-logo-icon />');
    $storeIcon = Blade::render('<x-lucide-store stroke-width="2.2" aria-hidden="true" />');

    expect($html)
        ->toContain('Greenland Marketplace')
        ->toContain('href="/services"')
        ->toContain('wire:navigate');

    expect($icon)->toBe($storeIcon);

    Setting::query()->where('key', 'site.logo_icon')->firstOrFail()->update(['value' => 'globe']);

    expect(Blade::render('<x-app-logo-icon />'))
        ->toBe(Blade::render('<x-lucide-globe stroke-width="2.2" aria-hidden="true" />'));
});

it('renders configured light and dark logos and shows the name when requested', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Greenland']);
    Setting::query()->where('key', 'site.logo_light')->firstOrFail()->update(['value' => 'https://cdn.example.test/greenland-light.svg']);
    Setting::query()->where('key', 'site.logo_dark')->firstOrFail()->update(['value' => 'https://cdn.example.test/greenland-dark.svg']);
    $this->withoutVite();

    $html = Blade::render('<x-app-logo href="/services" :with-name="true" />');

    expect($html)
        ->toContain('src="https://cdn.example.test/greenland-light.svg"')
        ->toContain('src="https://cdn.example.test/greenland-dark.svg"')
        ->toContain('alt="Greenland"')
        ->and(strip_tags($html))->toContain('Greenland');
});

it('preserves the Flux sidebar brand link and label', function (): void {
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    $html = Blade::render('<x-app-logo :sidebar="true" href="/dashboard" wire:navigate />');

    expect($html)
        ->toContain('href="/dashboard"')
        ->toContain('wire:navigate')
        ->toContain('Greenland');
});

it('rejects logo icons outside the supported marketplace set', function (): void {
    expect(fn (): string => Blade::render('<x-app-logo-icon icon="unknown-icon" />'))
        ->toThrow(ViewException::class, 'Unsupported site logo icon.');
});
