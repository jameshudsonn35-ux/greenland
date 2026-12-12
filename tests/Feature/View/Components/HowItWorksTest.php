<?php

use App\Models\PageSection;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders the six configured steps and matching artwork', function (): void {
    $this->withoutVite();

    $html = Blade::render('<x-home.how-it-works />');

    expect($html)
        ->toContain('data-source="config"')
        ->toContain('From sign-up to delivery in six steps.')
        ->toContain('Create your account')
        ->toContain('Add money to your wallet')
        ->toContain('Pick a service and a seller')
        ->toContain('On hold until you confirm')
        ->toContain('Your order is ready.')
        ->toContain('Confirm delivery')
        ->toContain('Ready to place your first order?')
        ->toContain('Demo copy. Order protection and payouts depend on the approved payment setup and providers.');

});

it('uses active database content and sanitizes unsafe step and CTA values', function (): void {
    $this->seed(PageSeeder::class);
    $this->withoutVite();

    $section = PageSection::query()->where('key', 'how-it-works')->firstOrFail();
    $data = $section->data;
    $data['cta']['primary']['url'] = 'javascript:alert(1)';

    $section->update([
        'title' => 'CMS timeline heading',
        'data' => $data,
    ]);

    $item = $section->items()->firstOrFail();
    $item->update(['title' => 'CMS step <script>alert(1)</script>']);

    $html = Blade::render('<x-home.how-it-works />');

    expect($html)
        ->toContain('data-source="database"')
        ->toContain('CMS timeline heading')
        ->toContain('CMS step')
        ->toContain('href="#"')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});
