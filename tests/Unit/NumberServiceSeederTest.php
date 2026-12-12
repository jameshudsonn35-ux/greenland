<?php

use App\Models\NumberService;
use Database\Seeders\NumberServiceSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_services');

    Schema::create('number_services', function (Blueprint $table): void {
        $table->id();
        $table->string('slug')->unique();
        $table->string('name');
        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->boolean('is_restricted')->default(false);
        $table->unsignedSmallInteger('sort_order')->default(0);
        $table->timestamps();
    });
});

it('updates static service details without overwriting admin controls', function (): void {
    config()->set('numbers.services', [
        ['slug' => 'whatsapp', 'name' => 'WhatsApp', 'description' => 'Verification service.'],
    ]);

    $seeder = app(NumberServiceSeeder::class);
    $seeder->run();
    $service = NumberService::query()->firstOrFail();

    expect($service->is_active)->toBeTrue();

    $service->forceFill(['is_active' => false, 'is_restricted' => true])->save();
    config()->set('numbers.services', [
        ['slug' => 'whatsapp', 'name' => 'WhatsApp Business', 'description' => 'Updated description.'],
    ]);
    $seeder->run();

    expect($service->fresh()->name)->toBe('WhatsApp Business')
        ->and($service->fresh()->is_active)->toBeFalse()
        ->and($service->fresh()->is_restricted)->toBeTrue();
    $this->assertDatabaseCount('number_services', 1);
});
