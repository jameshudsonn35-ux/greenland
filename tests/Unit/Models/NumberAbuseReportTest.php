<?php

use App\Enums\NumberAbuseCategory;
use App\Enums\NumberAbuseReportStatus;
use App\Models\NumberAbuseReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_abuse_reports');

    Schema::create('number_abuse_reports', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->unique();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('number_activation_id')->nullable();
        $table->unsignedBigInteger('number_rental_id')->nullable();
        $table->string('reported_by_type');
        $table->unsignedBigInteger('reported_by_id');
        $table->string('category');
        $table->string('status')->default('open');
        $table->text('notes')->nullable();
        $table->text('resolution')->nullable();
        $table->timestamp('resolved_at')->nullable();
        $table->unsignedBigInteger('resolved_by_admin_id')->nullable();
        $table->timestamps();
    });
});

it('generates a reference and records the resolving admin and outcome', function (): void {
    $report = NumberAbuseReport::query()->create([
        'user_id' => 12,
        'reported_by_type' => 'user',
        'reported_by_id' => 7,
        'category' => NumberAbuseCategory::Fraud,
        'notes' => 'Reported account activity.',
    ]);

    $resolved = $report->resolve(NumberAbuseReportStatus::ActionTaken, 'Account reviewed.', 42);

    expect($resolved)->toBeTrue()
        ->and($report->fresh()->reference)->toStartWith('NAR-')
        ->and($report->fresh()->status)->toBe(NumberAbuseReportStatus::ActionTaken)
        ->and($report->fresh()->resolved_by_admin_id)->toBe(42)
        ->and($report->fresh()->resolved_at)->not->toBeNull();
});

it('rejects non-final statuses and empty resolution notes', function (): void {
    $report = NumberAbuseReport::query()->create([
        'user_id' => 12,
        'reported_by_type' => 'user',
        'reported_by_id' => 7,
        'category' => NumberAbuseCategory::Spam,
    ]);

    expect(fn () => $report->resolve(NumberAbuseReportStatus::Investigating, 'Still reviewing.', 42))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $report->resolve(NumberAbuseReportStatus::Dismissed, '  ', 42))
        ->toThrow(InvalidArgumentException::class);

    expect($report->fresh()->status)->toBe(NumberAbuseReportStatus::Open);
});
