<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_order_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_service_mapping_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_order_reference', 120)->nullable();
            $table->unsignedSmallInteger('attempt_no')->default(1);
            $table->string('request_idempotency_key', 100)->unique();
            // queued, submitted, pending, processing, partially_fulfilled, fulfilled, failed,
            // canceled, refunded, expired, needs_review, unknown  (unknown = ambiguous, never auto-failover)
            $table->string('state', 30)->default('queued');
            $table->string('raw_status', 60)->nullable();            // provider's own status text
            $table->unsignedInteger('quantity_delivered')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('safe_error_code', 60)->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_order_reference'], 'provider_order_ref_unique');
            $table->index(['order_item_id', 'attempt_no']);
            $table->index(['state', 'last_polled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_order_attempts');
    }
};