<?php

use App\Enums\TopupOrderStatus;
use App\Events\Topups\TopupStatusChanged;
use App\Models\TopupOrder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('topup_orders');

    Schema::create('topup_orders', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->string('status')->default('pending');
        $table->json('meta')->nullable();
        $table->decimal('markup_percent', 6, 2)->default(0);
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->timestamp('next_check_at')->nullable();
        $table->timestamps();
    });
});

it('records provider submission and emits status events as an order progresses', function () {
    Event::fake([TopupStatusChanged::class]);
    $order = TopupOrder::query()->create();

    $processing = $order->transitionTo(TopupOrderStatus::Processing, 'Provider accepted the request.');
    $completed = $processing->transitionTo(TopupOrderStatus::Completed);

    expect($completed->status)->toBe(TopupOrderStatus::Completed)
        ->and($completed->submitted_at)->not->toBeNull()
        ->and($completed->completed_at)->not->toBeNull()
        ->and($completed->meta['timeline'])->toHaveCount(2);

    Event::assertDispatched(TopupStatusChanged::class, fn (TopupStatusChanged $event): bool => $event->from === TopupOrderStatus::Pending
        && $event->to === TopupOrderStatus::Processing);
    Event::assertDispatched(TopupStatusChanged::class, fn (TopupStatusChanged $event): bool => $event->from === TopupOrderStatus::Processing
        && $event->to === TopupOrderStatus::Completed);
});

it('rejects invalid status jumps without changing the order', function () {
    $order = TopupOrder::query()->create();

    expect(fn () => $order->transitionTo(TopupOrderStatus::Completed))
        ->toThrow(LogicException::class);

    expect($order->fresh()->status)->toBe(TopupOrderStatus::Pending);
});
