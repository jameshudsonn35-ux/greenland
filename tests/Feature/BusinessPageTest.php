<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders the reusable business page sections with configured defaults', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-business.preview />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('id="business-hero"')
        ->toContain('id="business-benefits"')
        ->toContain('id="business-advantages"')
        ->toContain('id="business-crypto-preview"')
        ->toContain('id="business-pricing"')
        ->toContain('id="business-faq"')
        ->toContain('Run your whole shop from one business account.')
        ->toContain('Your own storefront')
        ->toContain('POST /business/v1/orders')
        ->toContain('Compare current prices and plan features on the seller plans page.');
});

it('serves the business page from its public route', function (): void {
    $this->withoutVite();

    $this->get(route('business'))
        ->assertOk()
        ->assertSee('Greenland for business')
        ->assertSee('Why Greenland for business, instead of building it yourself')
        ->assertSee('Trade crypto with real people, step by step.')
        ->assertSee('Questions, answered.');
});

it('sanitizes CMS business copy, links, icons, and offer colors', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $hero = PageSection::query()->where('key', 'business-hero')->firstOrFail();
    $heroData = $hero->data;
    $heroData['primary_cta']['url'] = 'javascript:alert(1)';
    $hero->update([
        'title' => 'CMS business heading <script>alert(1)</script>',
        'data' => $heroData,
    ]);

    $benefit = PageSection::query()->where('key', 'business-benefits')->firstOrFail()->items()->firstOrFail();
    $benefit->update([
        'title' => 'CMS benefit <script>alert(1)</script>',
        'icon' => 'not-a-real-icon',
    ]);

    $offer = PageSection::query()->where('key', 'business-crypto-preview')->firstOrFail()->items()->firstOrFail();
    $offer->update(['color' => 'url(javascript:alert(1))']);

    $html = Blade::render('<x-business.preview />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS business heading')
        ->toContain('CMS benefit')
        ->toContain('href="#"')
        ->toContain('background-color: #16a34a')
        ->not->toContain('<script>')
        ->not->toContain('&lt;script&gt;')
        ->not->toContain('javascript:');
});
