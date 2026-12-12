<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('order_number', 30)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status', 40)->default('pending_payment');
            $table->string('payment_state', 30)->default('unpaid');
            $table->string('fulfillment_state', 30)->default('not_started');
            // none, provider_hold, delayed_payout, internal_restricted. Must match the approved legal/provider model
            $table->string('protection_mode', 30)->default('none');

            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('subtotal', 24, 8);
            $table->decimal('discount_amount', 24, 8)->default(0);
            $table->decimal('fee_total', 24, 8)->default(0);
            $table->decimal('tax_total', 24, 8)->default(0);
            $table->decimal('total', 24, 8);
            $table->decimal('seller_gross', 24, 8)->default(0);
            $table->decimal('seller_fee', 24, 8)->default(0);
            $table->decimal('seller_net', 24, 8)->default(0);
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('seller_accepted_at')->nullable();
            $table->timestamp('seller_deadline_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('buyer_confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('cancel_reason')->nullable();

            $table->unsignedInteger('row_version')->default(0);      // optimistic locking for release/refund races
            $table->string('idempotency_key', 100)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
            $table->index(['status', 'seller_deadline_at']);         // timeout job
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
