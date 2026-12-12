<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders the safety guide from configured defaults', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-safety.preview />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('A safer marketplace starts with clear steps.')
        ->toContain('safety-order-guide')
        ->toContain('Keep credentials private')
        ->toContain('Preview only')
        ->toContain('Do not assume a payment or displayed balance is escrow.');
});

it('serves the safety page from its public route', function (): void {
    $this->withoutVite();

    $this->get(route('safety'))
        ->assertOk()
        ->assertSee('Safety and rules')
        ->assertSee('Use every service responsibly.')
        ->assertSee('Crypto P2P is currently a preview.');
});

it('sanitizes CMS safety content, links, and icons', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $hero = PageSection::query()->where('key', 'safety-hero')->firstOrFail();
    $heroData = $hero->data;
    $heroData['primary_cta']['url'] = 'javascript:alert(1)';
    $hero->update([
        'title' => 'CMS safety heading <script>alert(1)</script>',
        'data' => $heroData,
    ]);

    $guideline = PageSection::query()->where('key', 'safety-guidelines')->firstOrFail()->items()->firstOrFail();
    $guideline->update([
        'title' => 'CMS safety rule <script>alert(1)</script>',
        'icon' => 'not-a-real-icon',
    ]);

    $html = Blade::render('<x-safety.preview />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS safety heading')
        ->toContain('CMS safety rule')
        ->toContain('href="#"')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});
