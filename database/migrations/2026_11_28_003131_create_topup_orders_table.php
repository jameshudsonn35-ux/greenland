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
        Schema::create('topup_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('topup_product_id')->constrained('topup_products')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained('provider_accounts')->nullOnDelete();
            $table->foreignId('topup_operator_id')->constrained('topup_operators')->restrictOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('provider_order_attempt_id')->nullable()
                ->constrained('provider_order_attempts')
                ->nullOnDelete();
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->text('recipient')->nullable();
            $table->string('recipient_masked', 40)->nullable();
            $table->string('recipient_hash', 64)->nullable();
            $table->string('type', 20);
            $table->decimal('quoted_price', 24, 8);
            $table->string('quote_currency', 10);
            $table->foreign('quote_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('receive_amount', 24, 8);
            $table->string('receive_currency', 10);
            $table->foreign('receive_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('provider_cost', 24, 8)->nullable();
            $table->string('provider_cost_currency', 10)->nullable();
            $table->foreign('provider_cost_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('markup_percent', 6, 2)->default(0);
            $table->decimal('fx_rate', 24, 12)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('provider_order_reference', 120)->nullable();
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_order_reference'], 'topup_provider_order_ref_unique');
            $table->index(['user_id', 'status', 'created_at'], 'topup_order_user_status_created_idx');
            $table->index(['status', 'next_check_at'], 'topup_order_status_check_idx');
            $table->index(['country_id', 'topup_operator_id', 'status'], 'topup_order_country_operator_idx');
            $table->index('recipient_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('topup_orders');
    }
};
