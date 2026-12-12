<?php

use Illuminate\Support\Facades\Blade;

it('renders public pages through the layouts namespace and includes its header components', function (): void {
    $this->withoutVite();

    $html = Blade::render(<<<'BLADE'
<x-layouts::public title="Services" current="services">
    <h1>Public page content</h1>
</x-layouts::public>
BLADE);

    expect($html)
        ->toContain('<title>Services')
        ->toContain('Public page content')
        ->toContain('Social marketing')
        ->toContain('Explore')
        ->toContain('Seller plans')
        ->toContain('Help center')
        ->toContain('id="gl-drawer"')
        ->toContain('livewire.js')
        ->toContain('id="gl-search-results"');
});
