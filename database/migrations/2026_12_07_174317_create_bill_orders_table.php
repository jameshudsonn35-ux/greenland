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
        Schema::create('bill_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('bill_product_id')->constrained('bill_products')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained('provider_accounts')->nullOnDelete();
            $table->foreignId('provider_order_attempt_id')->nullable()
                ->constrained('provider_order_attempts')
                ->nullOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->foreignId('refund_id')->nullable()->constrained('refunds')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->text('customer_data')->nullable();
            $table->json('customer_data_masked')->nullable();
            $table->string('customer_hash', 64)->nullable();
            $table->string('service', 40);
            $table->string('biller_name_snapshot');
            $table->string('product_name_snapshot');
            $table->decimal('amount', 24, 8);
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->decimal('quoted_price', 24, 8);
            $table->string('quote_currency', 10);
            $table->foreign('quote_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('provider_cost', 24, 8)->nullable();
            $table->string('provider_cost_currency', 10)->nullable();
            $table->foreign('provider_cost_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('markup_percent', 6, 2)->default(0);
            $table->decimal('fx_rate', 24, 12)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('refund_status', 20)->default('not_applicable');
            $table->string('provider_order_reference', 120)->nullable();
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->string('failure_reason')->nullable();
            $table->text('fulfillment_data')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_order_reference'], 'bill_provider_order_ref_unique');
            $table->index(['user_id', 'status', 'created_at'], 'bill_order_user_status_created_idx');
            $table->index(['status', 'next_check_at'], 'bill_order_status_check_idx');
            $table->index(['country_id', 'service', 'status'], 'bill_order_country_service_idx');
            $table->index('customer_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bill_orders');
    }
};
