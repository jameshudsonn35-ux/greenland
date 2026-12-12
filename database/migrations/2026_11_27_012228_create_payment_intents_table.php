<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('amount', 24, 8);
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            // created, requires_action, processing, succeeded, failed, canceled, unknown (ambiguous outcome)
            $table->string('status', 20)->default('created');
            $table->string('provider_reference', 120)->nullable();   // never store client secrets or card data
            $table->string('idempotency_key', 100)->unique();
            $table->string('failure_code', 60)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_reference'], 'intent_provider_ref_unique');
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('attempt_no')->default(1);
            $table->string('status', 20)->default('started');       // started, succeeded, failed, unknown
            $table->string('provider_reference', 120)->nullable();
            $table->string('request_idempotency_key', 100)->unique();
            $table->string('safe_error_code', 60)->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->index(['payment_intent_id', 'attempt_no']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 24, 8);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('reason', 60);
            $table->string('initiated_by_type', 20);                 // admin, system, buyer_request
            $table->unsignedBigInteger('initiated_by_id')->nullable();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_refund_reference', 120)->nullable();
            $table->string('status', 20)->default('initiated');      // initiated, pending, completed, failed, canceled
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_refund_reference'], 'refund_provider_ref_unique');
            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('payment_intents');
    }
};