<?php

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('settings');
    Schema::create('settings', function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
    });

    Setting::flush();
});

it('rebuilds the registry when the settings cache contains a non-array value', function (): void {
    Cache::put('settings.all', new stdClass);

    expect(Setting::has('missing.setting'))->toBeFalse()
        ->and(Cache::get('settings.all'))->toBe([]);
});

it('hydrates cached attributes and reads the seeded default when the value is null', function (): void {
    Cache::put('settings.all', [[
        'id' => 1,
        'key' => 'site.name',
        'value' => null,
        'type' => 'text',
        'default_value' => 'Greenland',
    ]]);

    expect(Setting::get('site.name'))->toBe('Greenland');
});
