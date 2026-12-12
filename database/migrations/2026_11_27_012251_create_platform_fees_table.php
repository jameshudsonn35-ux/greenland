<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('fee_rule_version', 40);
            $table->decimal('gross_basis', 24, 8);
            $table->decimal('fee_amount', 24, 8);
            $table->decimal('tax_amount', 24, 8)->default(0);
            $table->json('rule_snapshot')->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamps();

            $table->index('order_id');
        });

        // DERIVED CACHE. The ledger is the source of truth.
        Schema::create('seller_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('pending_amount', 24, 8)->default(0);
            $table->decimal('available_amount', 24, 8)->default(0);
            $table->decimal('reserved_amount', 24, 8)->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['user_id', 'currency_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_balances');
        Schema::dropIfExists('platform_fees');
    }
};