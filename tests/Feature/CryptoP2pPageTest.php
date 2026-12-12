<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders each reusable crypto preview section with configured defaults', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-crypto.preview />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('id="crypto-hero"')
        ->toContain('id="crypto-features"')
        ->toContain('id="crypto-offers"')
        ->toContain('id="crypto-room"')
        ->toContain('id="trader"')
        ->toContain('id="crypto-faq"')
        ->toContain('Buy and sell crypto with people you can verify.')
        ->toContain('Set your own price')
        ->toContain('Kelechi O.')
        ->toContain('This form does not save or send your email.');
});

it('serves the preview at its public route', function (): void {
    $this->withoutVite();

    $this->get(route('crypto-p2p'))
        ->assertOk()
        ->assertSee('Buy and sell crypto with people you can verify.')
        ->assertSee('Try a trade room.')
        ->assertSee('Be first in line.');
});

it('renders active CMS content while sanitizing links, markup, icons, and colors', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $hero = PageSection::query()->where('key', 'crypto-hero')->firstOrFail();
    $heroData = $hero->data;
    $heroData['primary_cta']['url'] = 'javascript:alert(1)';
    $hero->update([
        'title' => 'CMS crypto heading <script>alert(1)</script>',
        'data' => $heroData,
    ]);

    $feature = PageSection::query()->where('key', 'crypto-features')->firstOrFail()->items()->firstOrFail();
    $feature->update([
        'title' => 'CMS feature <script>alert(1)</script>',
        'icon' => 'not-a-real-icon',
    ]);

    $offer = PageSection::query()->where('key', 'crypto-offers')->firstOrFail()->items()->firstOrFail();
    $offer->update(['color' => 'url(javascript:alert(1))']);

    $html = Blade::render('<x-crypto.preview />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS crypto heading')
        ->toContain('CMS feature')
        ->toContain('href="#"')
        ->toContain('#16a34a')
        ->not->toContain('<script>')
        ->not->toContain('&lt;script&gt;')
        ->not->toContain('javascript:');
});
