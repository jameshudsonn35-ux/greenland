<?php

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventType;
use App\Enums\NumberMessageSource;
use App\Enums\NumberRentalStatus;
use App\Exceptions\InvalidNumberTransitionException;
use App\Models\NumberActivation;
use App\Models\NumberMessage;
use App\Models\NumberRental;
use App\Services\Numbers\NumberMessageRecorder;
use App\Services\Numbers\NumberTransitionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_activation_events');
    Schema::dropIfExists('number_messages');
    Schema::dropIfExists('number_activations');
    Schema::dropIfExists('number_rentals');

    Schema::create('number_activations', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->unsignedBigInteger('order_id');
        $table->unsignedBigInteger('order_item_id');
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('number_offer_id');
        $table->unsignedBigInteger('provider_id');
        $table->unsignedBigInteger('country_id');
        $table->unsignedBigInteger('number_service_id');
        $table->string('idempotency_key');
        $table->decimal('quoted_price', 18, 6);
        $table->string('quote_currency');
        $table->string('status')->default('pending');
        $table->string('refund_state')->default('not_applicable');
        $table->unsignedSmallInteger('sms_received_count')->default(0);
        $table->text('phone_number')->nullable();
        $table->string('phone_number_masked')->nullable();
        $table->string('phone_number_hash')->nullable();
        $table->string('provider_activation_ref')->nullable();
        $table->string('provider_raw_status')->nullable();
        $table->string('failure_code')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamp('cancel_allowed_at')->nullable();
        $table->boolean('can_get_another_sms')->default(false);
        $table->timestamp('last_polled_at')->nullable();
        $table->timestamp('next_poll_at')->nullable();
        $table->unsignedInteger('poll_attempts')->default(0);
        $table->boolean('risk_flag')->default(false);
        $table->unsignedBigInteger('provider_order_attempt_id')->nullable();
        $table->decimal('provider_cost', 18, 6)->nullable();
        $table->string('provider_cost_currency')->nullable();
        $table->timestamp('requested_at')->nullable();
        $table->timestamp('allocated_at')->nullable();
        $table->timestamp('first_message_at')->nullable();
        $table->timestamp('last_message_at')->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->timestamps();
    });

    Schema::create('number_rentals', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->unsignedBigInteger('order_id');
        $table->unsignedBigInteger('order_item_id');
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('number_offer_id');
        $table->unsignedBigInteger('provider_id');
        $table->unsignedBigInteger('country_id');
        $table->string('idempotency_key');
        $table->decimal('quoted_price', 18, 6);
        $table->string('quote_currency');
        $table->unsignedInteger('rental_hours');
        $table->string('status')->default('pending');
        $table->string('refund_state')->default('not_applicable');
        $table->unsignedInteger('sms_received_count')->default(0);
        $table->text('phone_number')->nullable();
        $table->string('phone_number_masked')->nullable();
        $table->string('phone_number_hash')->nullable();
        $table->string('provider_rental_ref')->nullable();
        $table->string('provider_raw_status')->nullable();
        $table->string('failure_code')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamp('starts_at')->nullable();
        $table->timestamp('last_polled_at')->nullable();
        $table->timestamp('next_poll_at')->nullable();
        $table->unsignedInteger('poll_attempts')->default(0);
        $table->boolean('risk_flag')->default(false);
        $table->unsignedBigInteger('provider_order_attempt_id')->nullable();
        $table->decimal('provider_cost', 18, 6)->nullable();
        $table->string('provider_cost_currency')->nullable();
        $table->unsignedSmallInteger('renewal_count')->default(0);
        $table->timestamp('requested_at')->nullable();
        $table->timestamp('allocated_at')->nullable();
        $table->timestamp('first_message_at')->nullable();
        $table->timestamp('last_message_at')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->timestamps();
    });

    Schema::create('number_activation_events', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('number_activation_id')->nullable();
        $table->unsignedBigInteger('number_rental_id')->nullable();
        $table->string('event_type');
        $table->string('from_status')->nullable();
        $table->string('to_status')->nullable();
        $table->string('source')->default('system');
        $table->string('actor_type')->nullable();
        $table->unsignedBigInteger('actor_id')->nullable();
        $table->string('provider_raw_status')->nullable();
        $table->string('reason_code')->nullable();
        $table->json('metadata')->nullable();
        $table->timestamp('created_at')->useCurrent();
    });

    Schema::create('number_messages', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('number_activation_id')->nullable();
        $table->unsignedBigInteger('number_rental_id')->nullable();
        $table->string('provider_message_ref')->nullable();
        $table->string('source');
        $table->text('sender')->nullable();
        $table->text('message_body')->nullable();
        $table->text('code')->nullable();
        $table->string('content_hash');
        $table->timestamp('received_at');
        $table->timestamp('retention_expires_at')->nullable();
        $table->timestamp('created_at')->useCurrent();
        $table->unique(['number_activation_id', 'content_hash']);
        $table->unique(['number_rental_id', 'content_hash']);
    });
});

it('records allowed activation transitions with an audit event', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $activation = NumberActivation::query()->create([
        'order_id' => 1,
        'order_item_id' => 1,
        'user_id' => 1,
        'number_offer_id' => 1,
        'provider_id' => 1,
        'country_id' => 1,
        'number_service_id' => 1,
        'idempotency_key' => 'activation-1',
        'quoted_price' => '1.000000',
        'quote_currency' => 'USD',
        'provider_cost' => '0.500000',
        'provider_cost_currency' => 'USD',
    ]);

    $updatedActivation = app(NumberTransitionService::class)
        ->transitionActivation($activation, NumberActivationStatus::Requesting);

    expect($updatedActivation->fresh()->status)->toBe(NumberActivationStatus::Requesting)
        ->and($updatedActivation->requested_at)->not->toBeNull();
    $this->assertDatabaseHas('number_activation_events', [
        'number_activation_id' => $activation->id,
        'event_type' => NumberEventType::StatusChanged->value,
        'from_status' => NumberActivationStatus::Pending->value,
        'to_status' => NumberActivationStatus::Requesting->value,
    ]);
});

it('rejects an invalid activation transition without recording an event', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $activation = NumberActivation::query()->create([
        'order_id' => 1,
        'order_item_id' => 1,
        'user_id' => 1,
        'number_offer_id' => 1,
        'provider_id' => 1,
        'country_id' => 1,
        'number_service_id' => 1,
        'idempotency_key' => 'activation-2',
        'quoted_price' => '1.000000',
        'quote_currency' => 'USD',
        'provider_cost' => '0.500000',
        'provider_cost_currency' => 'USD',
    ]);

    expect(fn () => app(NumberTransitionService::class)
        ->transitionActivation($activation, NumberActivationStatus::Completed))
        ->toThrow(InvalidNumberTransitionException::class);

    expect($activation->fresh()->status)->toBe(NumberActivationStatus::Pending);
    $this->assertDatabaseCount('number_activation_events', 0);
});

it('sets rental allocation timestamps when activating a rental', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $rental = NumberRental::query()->create([
        'order_id' => 1,
        'order_item_id' => 1,
        'user_id' => 1,
        'number_offer_id' => 1,
        'provider_id' => 1,
        'country_id' => 1,
        'idempotency_key' => 'rental-1',
        'quoted_price' => '2.000000',
        'quote_currency' => 'USD',
        'provider_cost' => '1.000000',
        'provider_cost_currency' => 'USD',
        'rental_hours' => 24,
    ]);

    $updatedRental = app(NumberTransitionService::class)
        ->transitionRental($rental, NumberRentalStatus::Active);

    expect($updatedRental->fresh()->status)->toBe(NumberRentalStatus::Active)
        ->and($updatedRental->allocated_at)->not->toBeNull()
        ->and($updatedRental->starts_at)->not->toBeNull();
});

it('records an activation message once and transitions the activation to sms received', function () {
    $this->travelTo('2026-01-01 00:00:00');

    $activation = NumberActivation::query()->create([
        'order_id' => 1,
        'order_item_id' => 1,
        'user_id' => 1,
        'number_offer_id' => 1,
        'provider_id' => 1,
        'country_id' => 1,
        'number_service_id' => 1,
        'idempotency_key' => 'activation-message-1',
        'quoted_price' => '1.000000',
        'quote_currency' => 'USD',
        'provider_cost' => '0.500000',
        'provider_cost_currency' => 'USD',
    ]);
    $transitions = app(NumberTransitionService::class);
    $transitions->transitionActivation($activation, NumberActivationStatus::Requesting);
    $waitingActivation = $transitions->transitionActivation($activation, NumberActivationStatus::WaitingForSms);

    $recorder = app(NumberMessageRecorder::class);
    $message = $recorder->recordForActivation(
        $waitingActivation,
        NumberMessageSource::Webhook,
        'provider-message-1',
        'Service',
        'Your verification code is 123456',
        '123456',
        now(),
    );
    $duplicate = $recorder->recordForActivation(
        $waitingActivation,
        NumberMessageSource::Webhook,
        'provider-message-1',
        'Service',
        'Your verification code is 123456',
        '123456',
        now(),
    );

    expect($message)->toBeInstanceOf(NumberMessage::class)
        ->and($duplicate)->toBeNull()
        ->and($waitingActivation->fresh()->status)->toBe(NumberActivationStatus::SmsReceived)
        ->and($waitingActivation->fresh()->sms_received_count)->toBe(1);
    $this->assertDatabaseCount('number_messages', 1);
    $this->assertDatabaseCount('number_activation_events', 4);
    $this->assertDatabaseHas('number_activation_events', [
        'number_activation_id' => $activation->id,
        'event_type' => NumberEventType::MessageReceived->value,
        'source' => 'webhook',
    ]);
});

it('records rental messages and increments the rental sms count without changing its state', function () {
    $rental = NumberRental::query()->create([
        'order_id' => 1,
        'order_item_id' => 1,
        'user_id' => 1,
        'number_offer_id' => 1,
        'provider_id' => 1,
        'country_id' => 1,
        'idempotency_key' => 'rental-message-1',
        'quoted_price' => '2.000000',
        'quote_currency' => 'USD',
        'provider_cost' => '1.000000',
        'provider_cost_currency' => 'USD',
        'rental_hours' => 24,
    ]);

    $message = app(NumberMessageRecorder::class)->recordForRental(
        $rental,
        NumberMessageSource::Poll,
        'rental-message-1',
        'Service',
        'Rental verification code: 654321',
        '654321',
        now(),
    );

    expect($message)->toBeInstanceOf(NumberMessage::class)
        ->and($rental->fresh()->sms_received_count)->toBe(1)
        ->and($rental->fresh()->status)->toBe(NumberRentalStatus::Pending);
    $this->assertDatabaseHas('number_activation_events', [
        'number_rental_id' => $rental->id,
        'event_type' => NumberEventType::MessageReceived->value,
        'source' => 'poller',
    ]);
});
