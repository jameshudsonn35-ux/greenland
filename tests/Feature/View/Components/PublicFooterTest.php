<?php

use App\Models\Setting;
use Database\Seeders\PolicySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Blade;

it('renders seeded site details, safe social links, and published footer policies', function (): void {
    $this->seed(SettingSeeder::class);
    $this->seed(PolicySeeder::class);

    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Greenland Footer Test']);
    Setting::query()->where('key', 'site.description')->firstOrFail()->update(['value' => 'A marketplace for digital services. <script>alert("xss")</script>']);
    Setting::query()->where('key', 'footer.risk_notice')->firstOrFail()->update(['value' => 'Orders carry service-specific risks.']);
    Setting::query()->where('key', 'social.facebook')->firstOrFail()->update(['value' => 'https://facebook.com/greenland']);
    Setting::query()->where('key', 'social.x')->firstOrFail()->update(['value' => 'javascript:alert(1)']);
    $this->withoutVite();

    $html = Blade::render('<x-public-footer />');

    expect($html)
        ->toContain('Greenland Footer Test')
        ->toContain('A marketplace for digital services.')
        ->toContain('&lt;script&gt;')
        ->toContain('https://facebook.com/greenland')
        ->toContain('All rights reserved.')
        ->toContain('Orders carry service-specific risks.')
        ->toContain('Terms')
        ->toContain('Privacy Notice')
        ->toContain('Cookies')
        ->not->toContain('javascript:alert(1)')
        ->not->toContain('<script>alert');
});

it('omits social links when the footer setting is disabled', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'footer.show_social_links')->firstOrFail()->update(['value' => '0']);
    $this->withoutVite();

    $html = Blade::render('<x-public-footer />');

    expect($html)->not->toContain('aria-label="Social links"');
});

it('does not render the removed footer call to action', function (): void {
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    $html = Blade::render('<x-public-footer />');

    expect($html)
        ->not->toContain('id="footer-cta-title"')
        ->not->toContain('Ready to get started?')
        ->not->toContain('Create free account')
        ->not->toContain('Learn more');
});
