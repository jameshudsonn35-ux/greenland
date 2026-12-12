<?php

use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves each configured service category with its own guide and demo options', function (): void {
    $this->withoutVite();

    foreach (array_keys(config('greenland.service_pages')) as $category) {
        $this->get(route('services.category', ['category' => $category]))
            ->assertOk()
            ->assertSee(config("greenland.service_pages.{$category}.title"))
            ->assertSee('service-listings')
            ->assertSee('Preview catalog')
            ->assertSee('not live provider offers');
    }
});

it('returns a not found response for unknown or unpublished service categories', function (): void {
    $this->withoutVite();

    $this->get('/services/not-a-service')->assertNotFound();

    $this->seed(PageSeeder::class);
    Page::query()->where('slug', 'service-social')->update(['is_published' => false]);

    $this->get('/services/social')->assertNotFound();
});

it('sanitizes CMS-managed category content before rendering it', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()
        ->where('key', 'service-category')
        ->whereHas('page', fn ($query) => $query->where('slug', 'service-proxies'))
        ->firstOrFail();
    $data = $section->data;
    $data['comparison'][0]['label'] = '<script>alert(1)</script>Updated proxy field';
    $data['listings'][0]['detail'] = '<img src=x onerror=alert(1)>Updated demo details';

    $section->update([
        'title' => 'CMS proxy guide <script>alert(1)</script>',
        'data' => $data,
    ]);

    $this->get('/services/proxies')
        ->assertOk()
        ->assertSee('CMS proxy guide')
        ->assertSee('Updated proxy field')
        ->assertSee('Updated demo details')
        ->assertDontSee('<script>')
        ->assertDontSee('onerror=');
});

it('redirects legacy service links to the new category pages', function (): void {
    $this->get('/numbers')->assertRedirect('/services/numbers');
    $this->get('/marketplace?cat=social')->assertRedirect('/services/social');
});
