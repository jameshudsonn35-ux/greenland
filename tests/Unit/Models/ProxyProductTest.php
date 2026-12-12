<?php

use App\Enums\ProxyOfferReviewStatus;
use App\Enums\ServiceType;
use App\Models\ProxyProduct;
use App\Services\Providers\Proxies\Adapters\IproyalResidentialAdapter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('proxy_products');
    Schema::dropIfExists('provider_capabilities');
    Schema::dropIfExists('provider_accounts');
    Schema::dropIfExists('providers');
    Schema::dropIfExists('countries');

    Schema::create('countries', function (Blueprint $table): void {
        $table->id();
        $table->char('iso2', 2);
    });

    Schema::create('providers', function (Blueprint $table): void {
        $table->id();
        $table->string('slug');
        $table->string('name');
        $table->string('health_status');
        $table->boolean('is_enabled');
        $table->boolean('in_maintenance');
        $table->timestamp('commercial_approved_at')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('provider_accounts', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->string('environment');
        $table->string('status');
    });

    Schema::create('provider_capabilities', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->string('capability');
        $table->string('country_code');
        $table->boolean('is_enabled');
    });

    Schema::create('proxy_products', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->string('provider_api');
        $table->string('rotation_mode')->default('rotating');
        $table->string('review_status')->default('draft');
        $table->timestamp('resale_confirmed_at')->nullable();
        $table->string('resale_reference')->nullable();
        $table->boolean('is_active')->default(false);
        $table->boolean('is_visible')->default(false);
        $table->unsignedInteger('stock_count')->nullable();
        $table->foreignId('country_id')->nullable();
        $table->timestamps();
    });

    config([
        'proxies.apis.test_proxy' => [
            'label' => 'Test proxy provider',
            'provider_slug' => 'test-proxy',
            'enabled' => true,
            'base_url' => 'https://proxy.example.test',
            'auth' => 'bearer',
            'adapter' => IproyalResidentialAdapter::class,
            'credentials' => ['api_token' => 'test-secret'],
            'env' => ['api_token' => 'PROXY_TEST_API_TOKEN'],
        ],
    ]);
});

it('sells only products backed by an approved and usable provider', function (): void {
    $providerId = DB::table('providers')->insertGetId([
        'slug' => 'test-proxy',
        'name' => 'Test Proxy',
        'health_status' => 'healthy',
        'is_enabled' => true,
        'in_maintenance' => false,
        'commercial_approved_at' => now(),
    ]);
    DB::table('provider_accounts')->insert([
        'provider_id' => $providerId,
        'environment' => 'production',
        'status' => 'valid',
    ]);
    DB::table('provider_capabilities')->insert([
        'provider_id' => $providerId,
        'capability' => ServiceType::Proxy->value,
        'country_code' => '*',
        'is_enabled' => true,
    ]);

    $product = ProxyProduct::query()->create(['provider_id' => $providerId, 'provider_api' => 'test_proxy']);
    $product->review_status = ProxyOfferReviewStatus::PendingReview;
    $product->save();
    $product->forceFill([
        'review_status' => ProxyOfferReviewStatus::Approved,
        'resale_confirmed_at' => now(),
        'resale_reference' => 'resale-agreement',
        'is_active' => true,
        'is_visible' => true,
    ])->save();

    expect($product->isSellable())->toBeTrue()
        ->and(ProxyProduct::query()->sellable()->whereKey($product->getKey())->exists())->toBeTrue();

    DB::table('provider_accounts')->update(['status' => 'invalid']);

    expect($product->isSellable())->toBeFalse()
        ->and(ProxyProduct::query()->sellable()->whereKey($product->getKey())->exists())->toBeFalse();

    DB::table('provider_accounts')->update(['status' => 'valid']);
    DB::table('provider_capabilities')->update(['is_enabled' => false]);

    expect($product->isSellable())->toBeFalse()
        ->and(ProxyProduct::query()->sellable()->whereKey($product->getKey())->exists())->toBeFalse();

    DB::table('provider_capabilities')->update(['is_enabled' => true]);
    config(['proxies.apis.test_proxy.enabled' => false]);

    expect($product->isSellable())->toBeFalse()
        ->and(ProxyProduct::query()->sellable()->whereKey($product->getKey())->exists())->toBeFalse();
});

it('rejects review approval that skips submission or lacks resale evidence', function (): void {
    $providerId = DB::table('providers')->insertGetId([
        'slug' => 'test-proxy',
        'name' => 'Test Proxy',
        'health_status' => 'healthy',
        'is_enabled' => true,
        'in_maintenance' => false,
        'commercial_approved_at' => now(),
    ]);
    $product = ProxyProduct::query()->create(['provider_id' => $providerId, 'provider_api' => 'test_proxy']);
    $product->forceFill([
        'review_status' => ProxyOfferReviewStatus::Approved,
        'resale_confirmed_at' => now(),
        'resale_reference' => 'resale-agreement',
    ]);

    expect(fn () => $product->save())
        ->toThrow(LogicException::class, 'The proxy product review status transition is not allowed.');

    $product->refresh();
    $product->review_status = ProxyOfferReviewStatus::PendingReview;
    $product->save();
    $product->review_status = ProxyOfferReviewStatus::Approved;
    $product->resale_confirmed_at = now();
    $product->resale_reference = null;

    expect(fn () => $product->save())
        ->toThrow(LogicException::class, 'A proxy product cannot be approved before resale permission is confirmed in writing.');
});
