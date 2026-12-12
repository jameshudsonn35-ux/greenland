<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders the five action tabs and animated preview without a pause control', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-home.actions />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('Tell us the job. We’ll find the seller.')
        ->toContain('Grow your audience')
        ->toContain('Receive a verification code')
        ->toContain('home-actions-stage')
        ->toContain('home-actions-railfill')
        ->not->toContain('Pause preview');

    expect(substr_count($html, 'role="tab"'))->toBe(5);
});

it('uses active database action copy and sanitizes unsafe links and markup', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'actions')->firstOrFail();
    $section->update(['title' => 'CMS action heading']);
    $item = $section->items()->firstOrFail();
    $data = $item->data;
    $data['cta'] = ['label' => 'Open action', 'url' => 'javascript:alert(1)'];
    $item->update([
        'title' => "Grow your audience <script>alert('xss')</script>",
        'data' => $data,
    ]);

    $html = Blade::render('<x-home.actions />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS action heading')
        ->toContain('Grow your audience alert(&#039;xss&#039;)')
        ->toContain('href="#"')
        ->not->toContain('<script>alert');
});

it('omits unsupported preview scenes and bounds the database autoplay interval', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'actions')->firstOrFail();
    $section->update(['data' => ['interval' => 1000]]);
    $item = $section->items()->firstOrFail();
    $data = $item->data;
    $data['scene'] = 'unsupported';
    $item->update(['data' => $data]);

    $html = Blade::render('<x-home.actions />');

    expect($html)
        ->toContain('--home-actions-duration: 3s;')
        ->toContain('Temporary numbers')
        ->not->toContain('Grow your audience');

    expect(substr_count($html, 'role="tab"'))->toBe(4);
});
