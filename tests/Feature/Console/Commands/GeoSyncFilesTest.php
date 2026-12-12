<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

it('cleans failed download attempts and proceeds to the next geo source', function (): void {
    $testDirectory = storage_path('framework/testing/geo-sync-' . bin2hex(random_bytes(8)));
    $rawPath = $testDirectory . '/raw';
    $outputPath = $testDirectory . '/data';

    File::ensureDirectoryExists($rawPath);
    File::ensureDirectoryExists($outputPath);

    config([
        'geo.raw_path' => $rawPath,
        'geo.storage_path' => $outputPath,
        'geo.sources.countries' => ['https://geo-test.example/countries.json'],
        'geo.sources.states' => ['https://geo-test.example/states.json'],
        'geo.sources.cities' => [
            'https://geo-test.example/cities-missing.json',
            'https://geo-test.example/cities-unavailable.json',
            'https://geo-test.example/cities.json',
        ],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'geo-test.example/countries.json' => Http::response([
            ['id' => 1, 'iso2' => 'NG', 'name' => 'Nigeria'],
        ]),
        'geo-test.example/states.json' => Http::response([]),
        'geo-test.example/cities-missing.json' => Http::response('Not found', 404),
        'geo-test.example/cities-unavailable.json' => Http::failedConnection(),
        'geo-test.example/cities.json' => Http::response([
            [
                'id' => 1,
                'country_code' => 'NG',
                'state_id' => null,
                'name' => 'Lagos',
                'latitude' => 6.45,
                'longitude' => 3.4,
            ],
        ]),
    ]);

    try {
        expect(Artisan::call('geo:sync-files', ['--no-enrich' => true]))->toBe(0);

        $manifest = json_decode(File::get($outputPath . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

        expect($manifest['counts'])->toBe([
            'countries' => 1,
            'states' => 0,
            'cities' => 1,
        ]);
        expect(File::get($outputPath . '/cities/NG.ndjson'))->toContain('"name":"Lagos"');
        expect(glob($rawPath . '/cities.json.*.part'))->toBe([]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://geo-test.example/cities-missing.json');
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://geo-test.example/cities-unavailable.json');
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://geo-test.example/cities.json');
    } finally {
        File::deleteDirectory($testDirectory);
    }
});
