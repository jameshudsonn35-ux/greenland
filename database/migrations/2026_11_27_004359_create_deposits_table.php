<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method', 40);                    // card, bank_transfer, mobile_money, paypal ...
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('requested_amount', 24, 8);
            $table->decimal('confirmed_amount', 24, 8)->nullable(); // set only from a verified provider event
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->string('status', 30)->default('created');
            $table->string('provider_reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamp('verified_webhook_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_reference'], 'deposit_provider_ref_unique');
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};