<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('reuses the home service cards and adds catalog guidance', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-services-page.preview />');

    expect($html)
        ->toContain('Nine services. One simple path.')
        ->toContain('data-source="config"')
        ->toContain('Temporary numbers')
        ->toContain('Know what you are ordering.')
        ->toContain('Start with what you need.')
        ->toContain('home-services-flow');
});

it('serves the services catalog from its public route', function (): void {
    $this->withoutVite();

    $this->get(route('services'))
        ->assertOk()
        ->assertSee('Digital services, all in one place.')
        ->assertSee('Nine services. One simple path.')
        ->assertSee('Check local availability');
});

it('sanitizes CMS services page text, links, and icons', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $hero = PageSection::query()->where('key', 'services-page-hero')->firstOrFail();
    $heroData = $hero->data;
    $heroData['primary_cta']['url'] = 'javascript:alert(1)';
    $hero->update([
        'title' => 'CMS-managed Services heading <script>alert(1)</script>',
        'data' => $heroData,
    ]);

    $benefit = PageSection::query()->where('key', 'services-page-benefits')->firstOrFail()->items()->firstOrFail();
    $benefit->update([
        'title' => 'CMS benefit <script>alert(1)</script>',
        'icon' => 'not-a-real-icon',
    ]);

    $html = Blade::render('<x-services-page.preview />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS-managed Services heading')
        ->toContain('CMS benefit')
        ->toContain('href="#"')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});
