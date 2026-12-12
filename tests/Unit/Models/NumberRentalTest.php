<?php

use App\Enums\NumberRentalStatus;
use App\Models\NumberRental;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_rentals');

    Schema::create('number_rentals', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->string('status')->default('pending');
        $table->string('refund_state')->default('not_applicable');
        $table->timestamp('next_poll_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });
});

it('selects only active rentals that are due for polling', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $dueRental = NumberRental::query()->create();
    $dueRental->status = NumberRentalStatus::Active;
    $dueRental->next_poll_at = now()->subMinute();
    $dueRental->save();

    $futureRental = NumberRental::query()->create();
    $futureRental->status = NumberRentalStatus::Active;
    $futureRental->next_poll_at = now()->addMinute();
    $futureRental->save();

    $pendingRental = NumberRental::query()->create();

    expect(NumberRental::dueForPolling()->pluck('id')->all())
        ->toBe([$dueRental->id]);

    expect($pendingRental->status)->toBe(NumberRentalStatus::Pending);
});
