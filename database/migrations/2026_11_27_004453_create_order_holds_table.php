<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('release_wallet_transaction_id')->nullable()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('settlement_wallet_transaction_id')->nullable()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('refund_wallet_transaction_id')->nullable()->constrained('wallet_transactions')->restrictOnDelete();
            $table->decimal('amount', 24, 8);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('status', 30)->default('not_held');       // App\Enums\HoldStatus
            // How the hold is actually achieved. Must be legally/provider approved before use.
            $table->string('mechanism', 40)->nullable();             // provider_hold, delayed_settlement, internal_restricted
            $table->string('mechanism_reference', 120)->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('release_eligible_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->unsignedInteger('row_version')->default(0);      // exactly one terminal action (release OR refund) wins
            $table->timestamps();

            $table->index(['status', 'release_eligible_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_holds');
    }
};
