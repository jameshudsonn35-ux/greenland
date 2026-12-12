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
        Schema::create('bill_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->constrained('provider_accounts')->restrictOnDelete();
            $table->foreignId('provider_capability_id')->constrained('provider_capabilities')->restrictOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->string('service', 40);
            $table->string('biller_code', 120);
            $table->string('biller_name');
            $table->string('provider_product_code', 120);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('amount_type', 20)->default('fixed');
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('provider_cost_currency', 10)->nullable();
            $table->foreign('provider_cost_currency')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('fixed_amount', 24, 8)->nullable();
            $table->decimal('minimum_amount', 24, 8)->nullable();
            $table->decimal('maximum_amount', 24, 8)->nullable();
            $table->decimal('provider_cost_fixed', 24, 8)->nullable();
            $table->decimal('provider_cost_rate', 24, 12)->nullable();
            $table->decimal('markup_percent', 6, 2)->nullable();
            $table->decimal('service_fee_fixed', 24, 8)->nullable();
            $table->decimal('service_fee_percent', 6, 2)->nullable();
            $table->json('customer_fields')->nullable();
            $table->boolean('requires_validation')->default(false);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_visible')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('provider_data_hash', 64)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(
                ['provider_id', 'country_id', 'service', 'provider_product_code'],
                'bill_product_provider_code_unique',
            );
            $table->index(['country_id', 'service', 'is_active', 'is_visible'], 'bill_product_country_service_idx');
            $table->index(['provider_capability_id', 'is_active', 'is_visible'], 'bill_product_capability_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bill_products');
    }
};
