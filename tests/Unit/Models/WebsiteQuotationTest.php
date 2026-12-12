<?php

use App\Enums\WebsiteQuotationStatus;
use App\Models\WebsiteQuotation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('website_quotations');

    Schema::create('website_quotations', function (Blueprint $table): void {
        $table->id();
        $table->string('reference');
        $table->unsignedBigInteger('website_project_id');
        $table->unsignedBigInteger('created_by_admin_id');
        $table->unsignedSmallInteger('version');
        $table->string('status');
        $table->text('scope');
        $table->json('deliverables')->nullable();
        $table->json('feature_breakdown')->nullable();
        $table->unsignedBigInteger('development_minor');
        $table->unsignedBigInteger('additional_minor')->default(0);
        $table->unsignedBigInteger('discount_minor')->default(0);
        $table->unsignedBigInteger('total_minor');
        $table->string('currency_code');
        $table->unsignedSmallInteger('delivery_days');
        $table->unsignedSmallInteger('revision_limit')->default(2);
        $table->text('support_terms')->nullable();
        $table->text('payment_terms')->nullable();
        $table->text('customer_note')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamp('sent_at')->nullable();
        $table->timestamp('viewed_at')->nullable();
        $table->timestamp('accepted_at')->nullable();
        $table->timestamps();
    });
});

it('allows draft quotations to change their scope and price', function () {
    $quotation = WebsiteQuotation::query()->create([
        'reference' => 'WQ-0001',
        'website_project_id' => 1,
        'created_by_admin_id' => 1,
        'version' => 1,
        'status' => WebsiteQuotationStatus::Draft,
        'scope' => 'Initial scope',
        'development_minor' => 10000,
        'total_minor' => 10000,
        'currency_code' => 'USD',
        'delivery_days' => 7,
    ]);

    $quotation->update([
        'scope' => 'Updated scope',
        'total_minor' => 12000,
    ]);

    expect($quotation->fresh()->scope)->toBe('Updated scope')
        ->and($quotation->fresh()->total_minor)->toBe(12000);
});

it('rejects scope and price changes after a quotation is sent', function () {
    $quotation = WebsiteQuotation::query()->create([
        'reference' => 'WQ-0002',
        'website_project_id' => 1,
        'created_by_admin_id' => 1,
        'version' => 1,
        'status' => WebsiteQuotationStatus::Sent,
        'scope' => 'Sent scope',
        'development_minor' => 10000,
        'total_minor' => 10000,
        'currency_code' => 'USD',
        'delivery_days' => 7,
    ]);

    expect(fn () => $quotation->update([
        'scope' => 'Changed scope',
        'total_minor' => 12000,
    ]))->toThrow(LogicException::class, 'A sent quotation cannot be edited.');

    expect($quotation->fresh()->scope)->toBe('Sent scope')
        ->and($quotation->fresh()->total_minor)->toBe(10000);
});

it('allows sent quotations to record customer views', function () {
    $quotation = WebsiteQuotation::query()->create([
        'reference' => 'WQ-0003',
        'website_project_id' => 1,
        'created_by_admin_id' => 1,
        'version' => 1,
        'status' => WebsiteQuotationStatus::Sent,
        'scope' => 'Sent scope',
        'development_minor' => 10000,
        'total_minor' => 10000,
        'currency_code' => 'USD',
        'delivery_days' => 7,
    ]);

    $quotation->update(['viewed_at' => '2026-01-02 03:04:05']);

    expect($quotation->fresh()->viewed_at->toDateTimeString())->toBe('2026-01-02 03:04:05');
});
