<?php

use App\Enums\TopupProductReviewStatus;
use App\Models\TopupProduct;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('topup_products');
    Schema::dropIfExists('topup_provider_operators');
    Schema::dropIfExists('topup_operators');
    Schema::dropIfExists('provider_capabilities');
    Schema::dropIfExists('topup_provider_accounts');
    Schema::dropIfExists('provider_accounts');
    Schema::dropIfExists('providers');
    Schema::dropIfExists('countries');

    Schema::create('countries', function (Blueprint $table): void {
        $table->id();
        $table->char('iso2', 2);
        $table->boolean('supports_topups');
        $table->boolean('is_active');
        $table->boolean('allow_checkout');
        $table->string('risk_level');
    });

    Schema::create('providers', function (Blueprint $table): void {
        $table->id();
        $table->boolean('is_enabled');
        $table->boolean('in_maintenance');
        $table->string('health_status');
        $table->softDeletes();
    });

    Schema::create('provider_accounts', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->string('status');
    });

    Schema::create('topup_provider_accounts', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_account_id');
        $table->boolean('is_active');
    });

    Schema::create('provider_capabilities', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->string('capability');
        $table->string('country_code');
        $table->boolean('is_enabled');
    });

    Schema::create('topup_operators', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('country_id');
        $table->boolean('is_active');
    });

    Schema::create('topup_provider_operators', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('provider_id');
        $table->foreignId('topup_operator_id');
        $table->boolean('supports_airtime');
        $table->boolean('supports_data');
        $table->boolean('is_active');
    });

    Schema::create('topup_products', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('topup_provider_operator_id')->nullable();
        $table->foreignId('topup_operator_id')->nullable();
        $table->string('type')->default('airtime');
        $table->string('denomination_type')->default('fixed');
        $table->string('review_status')->default('draft');
        $table->boolean('is_active')->default(false);
        $table->boolean('is_visible')->default(false);
        $table->timestamps();
    });
});

it('rejects publishing a product before review approval', function () {
    $product = TopupProduct::query()->create();
    $product->review_status = TopupProductReviewStatus::Approved;

    expect(fn () => $product->save())
        ->toThrow(LogicException::class, 'The top-up product review status transition is not allowed.');

    expect($product->fresh()->review_status)->toBe(TopupProductReviewStatus::Draft);
});

it('allows a product to progress through review before approval', function () {
    $product = TopupProduct::query()->create();
    $product->review_status = TopupProductReviewStatus::PendingReview;
    $product->save();
    $product->review_status = TopupProductReviewStatus::Approved;
    $product->save();

    expect($product->fresh()->review_status)->toBe(TopupProductReviewStatus::Approved);
});

it('only treats products as sellable when their provider and country are enabled', function () {
    $countryId = DB::table('countries')->insertGetId([
        'iso2' => 'US',
        'supports_topups' => true,
        'is_active' => true,
        'allow_checkout' => true,
        'risk_level' => 'standard',
    ]);
    $providerId = DB::table('providers')->insertGetId([
        'is_enabled' => true,
        'in_maintenance' => false,
        'health_status' => 'healthy',
    ]);
    $providerAccountId = DB::table('provider_accounts')->insertGetId([
        'provider_id' => $providerId,
        'status' => 'valid',
    ]);
    DB::table('topup_provider_accounts')->insert([
        'provider_account_id' => $providerAccountId,
        'is_active' => true,
    ]);
    $operatorId = DB::table('topup_operators')->insertGetId([
        'country_id' => $countryId,
        'is_active' => true,
    ]);
    $providerOperatorId = DB::table('topup_provider_operators')->insertGetId([
        'provider_id' => $providerId,
        'topup_operator_id' => $operatorId,
        'supports_airtime' => true,
        'supports_data' => false,
        'is_active' => true,
    ]);
    $productId = DB::table('topup_products')->insertGetId([
        'topup_provider_operator_id' => $providerOperatorId,
        'topup_operator_id' => $operatorId,
        'type' => 'airtime',
        'review_status' => 'approved',
        'is_active' => true,
        'is_visible' => true,
    ]);
    DB::table('provider_capabilities')->insert([
        'provider_id' => $providerId,
        'capability' => 'topup',
        'country_code' => 'US',
        'is_enabled' => true,
    ]);

    $product = TopupProduct::query()->findOrFail($productId);

    expect($product->isSellable())->toBeTrue()
        ->and(TopupProduct::query()->sellable()->exists())->toBeTrue();

    DB::table('provider_capabilities')->update(['is_enabled' => false]);

    expect($product->isSellable())->toBeFalse()
        ->and(TopupProduct::query()->sellable()->exists())->toBeFalse();

    DB::table('provider_capabilities')->update(['is_enabled' => true]);
    DB::table('topup_provider_accounts')->update(['is_active' => false]);

    expect($product->isSellable())->toBeFalse()
        ->and(TopupProduct::query()->sellable()->exists())->toBeFalse();
});
