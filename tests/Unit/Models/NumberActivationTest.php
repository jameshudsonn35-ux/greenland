<?php

use App\Enums\NumberActivationStatus;
use App\Models\NumberActivation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_activations');

    Schema::create('number_activations', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->string('status')->default('pending');
        $table->string('refund_state')->default('not_applicable');
        $table->unsignedSmallInteger('sms_received_count')->default(0);
        $table->boolean('can_get_another_sms')->default(false);
        $table->unsignedInteger('poll_attempts')->default(0);
        $table->boolean('risk_flag')->default(false);
        $table->timestamp('cancel_allowed_at')->nullable();
        $table->timestamps();
    });
});

it('allows cancellation before any SMS when the provider delay has elapsed', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $activation = NumberActivation::query()->create();
    $activation->status = NumberActivationStatus::WaitingForSms;
    $activation->cancel_allowed_at = now()->subMinute();
    $activation->save();

    expect($activation->isCancellable())->toBeTrue();

    $activation->cancel_allowed_at = now()->addMinute();

    expect($activation->isCancellable())->toBeFalse();

    $activation->cancel_allowed_at = now()->subMinute();
    $activation->sms_received_count = 1;

    expect($activation->isCancellable())->toBeFalse();
});
