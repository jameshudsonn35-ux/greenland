<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders static feature cards and a horizontally scrollable service-chip row', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-home.features />');
    preg_match('/id="gl-feature-cards"\s+class="([^"]+)"/s', $html, $featureGrid);
    preg_match('/id="gl-service-chips"\s+role="region"\s+aria-label="[^"]+"\s+tabindex="0"\s+class="([^"]+)"/s', $html, $serviceChips);

    expect($html)
        ->toContain('Every step of an order is covered, from checkout to payout')
        ->toContain('Verified sellers')
        ->toContain('Social marketing')
        ->toContain('--service-chip-duration: 44s')
        ->toContain('home-service-chip-track')
        ->not->toContain('Pause scrolling');

    expect($featureGrid[1])->toContain('grid')->not->toContain('overflow-x-auto');
    expect($serviceChips[1])->toContain('home-service-chip-marquee');
});

it('uses active database feature content ahead of config defaults', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'features')->firstOrFail();
    $section->update(['title' => 'CMS feature heading']);
    $section->items()->firstOrFail()->update(['title' => 'CMS-managed feature']);

    $html = Blade::render('<x-home.features />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS feature heading')
        ->toContain('CMS-managed feature');
});
