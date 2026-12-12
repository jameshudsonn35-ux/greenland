<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 40);                       // deposit, purchase, sale_release, refund, withdrawal, fee, adjustment, reversal
            $table->string('status', 30)->default('pending'); // pending, posted, failed, reversed
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('gross', 24, 8);
            $table->decimal('fee', 24, 8)->default(0);
            $table->decimal('net', 24, 8);
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_reference', 120)->nullable();
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->nullableMorphs('reference');              // order, deposit, withdrawal, refund ...
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_reference'], 'wallet_tx_provider_ref_unique');
            $table->index(['user_id', 'created_at']);
            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
