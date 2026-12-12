<?php

use App\Enums\NumberOfferReviewStatus;
use App\Models\NumberOffer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_offers');

    Schema::create('number_offers', function (Blueprint $table): void {
        $table->id();
        $table->string('number_type')->default('activation');
        $table->string('review_status')->default('draft');
        $table->boolean('is_active')->default(false);
        $table->boolean('is_visible')->default(false);
        $table->unsignedInteger('stock_count')->nullable();
        $table->timestamps();
    });
});

it('sells only approved active visible offers with available stock', function () {
    $offer = new NumberOffer([
        'review_status' => NumberOfferReviewStatus::Approved,
        'is_active' => true,
        'is_visible' => true,
        'stock_count' => 3,
    ]);

    expect($offer->isSellable())->toBeTrue();

    $offer->stock_count = 0;

    expect($offer->isSellable())->toBeFalse();
});

it('rejects review transitions that bypass submission', function () {
    $offer = NumberOffer::query()->create([
        'number_type' => 'activation',
        'review_status' => NumberOfferReviewStatus::Draft,
        'is_active' => false,
        'is_visible' => false,
    ]);

    expect(fn () => $offer->update(['review_status' => NumberOfferReviewStatus::Approved]))
        ->toThrow(LogicException::class, 'The number offer review status transition is not allowed.');
});
