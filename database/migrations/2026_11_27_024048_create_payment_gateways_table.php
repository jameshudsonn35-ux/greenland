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
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('driver', 40);
            $table->string('type', 20);
            $table->string('mode', 20)->default('sandbox');
            $table->boolean('supports_deposits')->default(true);
            $table->boolean('supports_withdrawals')->default(false);
            $table->boolean('supports_refunds')->default(false);
            $table->boolean('supports_partial_refunds')->default(false);
            $table->boolean('supports_webhooks')->default(true);
            $table->json('supported_currencies')->nullable();
            $table->json('allowed_countries')->nullable();
            $table->json('blocked_countries')->nullable();
            $table->boolean('requires_proof')->default(false);
            $table->boolean('deposit_needs_approval')->default(false);
            $table->boolean('withdrawal_needs_approval')->default(true);
            $table->decimal('minimum_amount', 24, 8)->nullable();
            $table->decimal('maximum_amount', 24, 8)->nullable();
            $table->json('config')->nullable();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
            $table->index(['driver', 'mode']);
            $table->index(['provider_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
