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
        Schema::create('gift_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('provider_service_mapping_id')
                ->nullable()
                ->constrained('provider_service_mappings')
                ->nullOnDelete();

            $table->string('provider_product_code', 120)->nullable();
            $table->string('provider_delivery_reference', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->text('tracking_url')->nullable();

            $table->string('country_code', 2);
            $table->text('address_ciphertext')->nullable();
            $table->timestamp('address_confirmed_at')->nullable();
            $table->timestamp('address_retention_until')->nullable();
            $table->timestamp('address_redacted_at')->nullable();

            $table->string('status', 30)->default('pending');
            $table->string('provider_status', 60)->nullable();
            $table->string('shipping_method', 40)->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->text('internal_note')->nullable();

            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('delivery_fee_amount', 24, 8)->default(0);

            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('out_for_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('delivery_failed_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'estimated_delivery_at'], 'gift_delivery_status_eta_idx');
            $table->index(['country_code', 'status'], 'gift_delivery_country_status_idx');
            $table->index(['provider_id', 'status'], 'gift_delivery_provider_status_idx');
            $table->index(['address_retention_until', 'address_redacted_at'], 'gift_delivery_address_retention_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_deliveries');
    }
};
