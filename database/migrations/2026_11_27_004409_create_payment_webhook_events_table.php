<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('external_event_id', 150);
            $table->string('event_type', 120)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_state', 20)->default('received'); // received, processing, processed, failed, ignored
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('payload_hash', 64)->nullable();
            $table->json('payload_redacted')->nullable();                // never store secrets or full PII
            $table->string('error_code', 60)->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'external_event_id'], 'payment_webhook_event_unique');
            $table->index(['processing_state', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
    }
};
