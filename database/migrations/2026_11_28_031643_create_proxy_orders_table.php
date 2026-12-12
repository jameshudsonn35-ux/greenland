<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();

            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('proxy_product_id')->constrained('proxy_products')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained('provider_accounts')->nullOnDelete();
            $table->foreignId('provider_order_attempt_id')->nullable()->constrained('provider_order_attempts')->nullOnDelete();
            $table->string('provider_api', 60);                 // copied from the product at purchase time
            $table->string('provider_sku', 120);                // immutable provider product identifier snapshot
            $table->string('provider_order_ref', 120)->nullable(); // provider order id (static IP products)
            $table->string('provider_user_ref', 120)->nullable();  // provider sub-user / zone id (traffic products)
            $table->string('idempotency_key', 100)->unique();

            $table->string('status', 30)->default('pending');            // ProxyOrderStatus
            $table->string('delivery_state', 30)->default('not_delivered'); // ProxyDeliveryState
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('refund_state', 30)->default('not_applicable'); // ProxyRefundState
            $table->foreignId('refund_id')->nullable()->constrained('refunds')->nullOnDelete();
            $table->string('failure_code', 60)->nullable();

            // What was bought (snapshot, so later product edits never change a customer's order).
            $table->string('proxy_type', 20);
            $table->string('pricing_model', 20);
            $table->string('rotation_mode', 20);
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('region', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedInteger('sticky_session_minutes')->nullable();
            $table->decimal('quantity', 12, 3);                  // GB or number of IPs
            $table->unsignedBigInteger('traffic_quota_bytes')->nullable();
            $table->unsignedBigInteger('traffic_used_bytes')->default(0);
            $table->unsignedInteger('ip_count')->nullable();
            $table->unsignedSmallInteger('term_days')->nullable();

            // Money: exact decimals. quoted_* is what the customer was quoted; provider_cost_* what the provider charged.
            $table->decimal('quoted_price', 18, 6);
            $table->string('quote_currency', 10);
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_cost_currency', 10);
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();

            $table->boolean('auto_renew')->default(false);        // only ever true with explicit customer consent
            $table->boolean('risk_flag')->default(false);
            $table->unsignedInteger('usage_sync_attempts')->default(0);

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamp('credentials_delivered_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamp('last_usage_sync_at')->nullable();
            $table->timestamp('next_usage_sync_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at'], 'po_status_expires_idx');
            $table->index(['status', 'next_usage_sync_at'], 'po_status_sync_idx');
            $table->index(['user_id', 'status'], 'po_user_status_idx');
            $table->unique(['provider_api', 'provider_order_ref'], 'po_api_order_ref_unique');
            $table->unique(['provider_api', 'provider_user_ref'], 'po_api_user_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_orders');
    }
};