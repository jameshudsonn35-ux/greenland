<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders nine service cards with animated three-step flows', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-home.services />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('Nine services. One simple path.')
        ->toContain('Social marketing')
        ->toContain('Temporary numbers')
        ->toContain('Websites built for you')
        ->toContain('gl-services-play-all')
        ->toContain('home-services-flow')
        ->toContain('See options for Social marketing')
        ->not->toContain('Pause');

    expect(substr_count($html, 'class="home-services-tile'))->toBe(9)
        ->and(substr_count($html, 'class="home-services-step"'))->toBe(27);
});

it('uses active database service content and sanitizes unsafe links and markup', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'services')->firstOrFail();
    $section->update(['title' => 'CMS service heading']);

    $item = $section->items()->firstOrFail();
    $data = $item->data;
    $data['url'] = 'javascript:alert(1)';
    $data['flow'][0]['label'] = '<script>alert(1)</script>Pick a service';

    $item->update([
        'title' => 'CMS-managed <script>alert(1)</script> service',
        'icon' => 'not-a-real-icon',
        'data' => $data,
    ]);

    $html = Blade::render('<x-home.services />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS service heading')
        ->toContain('CMS-managed')
        ->toContain('href="#"')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});

it('falls back to configured services when the CMS has no valid flows', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'services')->firstOrFail();

    foreach ($section->items as $item) {
        $data = $item->data;
        $data['flow'] = [];
        $item->update(['data' => $data]);
    }

    $html = Blade::render('<x-home.services />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('Nine services. One simple path.')
        ->toContain('Social marketing');
});
