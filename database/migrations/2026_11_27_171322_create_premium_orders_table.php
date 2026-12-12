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
        Schema::create('premium_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('premium_plan_id')->constrained('premium_plans')->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('providers')->nullOnDelete();
            $table->foreignId('provider_service_mapping_id')->nullable()->constrained('provider_service_mappings')->nullOnDelete();
            $table->foreignId('provider_order_attempt_id')->nullable()->constrained('provider_order_attempts')->nullOnDelete();

            $table->string('status', 30)->default('queued');
            $table->string('fulfillment_method', 50);
            $table->text('recipient_ciphertext')->nullable();
            $table->timestamp('recipient_redacted_at')->nullable();
            $table->string('primary_identifier_type', 20);
            $table->string('primary_identifier_masked', 190);
            $table->char('region_code', 2)->nullable();

            $table->string('provider_product_code', 120)->nullable();
            $table->json('activation_guide_snapshot')->nullable();
            $table->text('instructions_snapshot')->nullable();
            $table->unsignedInteger('estimated_fulfillment_minutes')->nullable();
            $table->string('failure_code', 60)->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('awaiting_recipient_at')->nullable();
            $table->timestamp('manual_review_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'premium_orders_status_created_idx');
            $table->index(['provider_id', 'status'], 'premium_orders_provider_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('premium_orders');
    }
};
