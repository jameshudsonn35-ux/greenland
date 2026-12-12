<?php

use App\Enums\NumberRestrictionType;
use App\Models\Country;
use App\Models\NumberRestriction;
use App\Models\NumberService;
use App\Services\Numbers\NumberRestrictionResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_restrictions');
    Schema::dropIfExists('number_services');
    Schema::dropIfExists('countries');

    Schema::create('countries', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->boolean('allow_checkout')->default(true);
        $table->string('risk_level')->default('standard');
        $table->timestamps();
    });

    Schema::create('number_services', function (Blueprint $table): void {
        $table->id();
        $table->string('slug')->unique();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->boolean('is_restricted')->default(false);
        $table->timestamps();
    });

    Schema::create('number_restrictions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('number_service_id')->nullable();
        $table->unsignedBigInteger('country_id')->nullable();
        $table->unsignedBigInteger('created_by_admin_id')->nullable();
        $table->string('restriction_type');
        $table->text('reason')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamp('starts_at')->useCurrent();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });
});

it('returns the strongest active restriction matching the service and country', function (): void {
    $service = NumberService::query()->create(['slug' => 'whatsapp', 'name' => 'WhatsApp'])->refresh();
    $country = Country::query()->create(['name' => 'Greenland'])->refresh();
    $otherCountry = Country::query()->create(['name' => 'Other']);
    $otherService = NumberService::query()->create(['slug' => 'telegram', 'name' => 'Telegram']);

    NumberRestriction::query()->create([
        'restriction_type' => NumberRestrictionType::ReviewRequired,
        'reason' => 'Global review',
    ]);
    NumberRestriction::query()->create([
        'number_service_id' => $service->id,
        'restriction_type' => NumberRestrictionType::KycRequired,
        'reason' => 'Service verification',
    ]);
    NumberRestriction::query()->create([
        'country_id' => $otherCountry->id,
        'restriction_type' => NumberRestrictionType::Blocked,
        'reason' => 'Different country',
    ]);
    NumberRestriction::query()->create([
        'number_service_id' => $otherService->id,
        'country_id' => $country->id,
        'restriction_type' => NumberRestrictionType::Blocked,
        'reason' => 'Different service',
    ]);

    $restriction = app(NumberRestrictionResolver::class)->resolve($service, $country);

    expect($restriction)->toBe(NumberRestrictionType::KycRequired);
});

it('blocks checkout when a country or service is unavailable and ignores expired restrictions', function (): void {
    $service = NumberService::query()->create(['slug' => 'whatsapp', 'name' => 'WhatsApp'])->refresh();
    $country = Country::query()->create(['name' => 'Greenland', 'allow_checkout' => false]);

    NumberRestriction::query()->create([
        'restriction_type' => NumberRestrictionType::Blocked,
        'starts_at' => now()->subDays(2),
        'expires_at' => now()->subDay(),
    ]);

    $resolver = app(NumberRestrictionResolver::class);

    expect($resolver->resolve($service, $country))->toBe(NumberRestrictionType::Blocked);

    $country->forceFill(['allow_checkout' => true])->save();
    $country->refresh();

    expect($resolver->resolve($service, $country))->toBeNull();

    $service->forceFill(['is_active' => false])->save();
    $service->refresh();

    expect($resolver->resolve($service, $country))->toBe(NumberRestrictionType::Blocked);
});

it('requires review for high-risk countries and restricted services', function (): void {
    $service = NumberService::query()->create(['slug' => 'whatsapp', 'name' => 'WhatsApp'])->refresh();
    $country = Country::query()->create(['name' => 'Greenland', 'risk_level' => 'high'])->refresh();

    expect(app(NumberRestrictionResolver::class)->resolve($service, $country))
        ->toBe(NumberRestrictionType::ReviewRequired);

    $country->forceFill(['risk_level' => 'standard'])->save();
    $service->forceFill(['is_restricted' => true])->save();
    $country->refresh();
    $service->refresh();

    expect(app(NumberRestrictionResolver::class)->resolve($service, $country))
        ->toBe(NumberRestrictionType::ReviewRequired);
});
