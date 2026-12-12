<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_activations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('number_offer_id')->constrained('number_offers')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_order_attempt_id')->nullable()->constrained('provider_order_attempts')->nullOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('number_service_id')->constrained('number_services')->restrictOnDelete();
            $table->string('provider_activation_ref', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->text('phone_number')->nullable();
            $table->string('phone_number_masked', 40)->nullable();
            $table->string('phone_number_hash', 64)->nullable()->index();
            $table->string('status', 30)->default('pending');
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('refund_state', 30)->default('not_applicable');
            $table->unsignedBigInteger('refund_id')->nullable()->index();
            $table->string('failure_code', 60)->nullable();
            $table->decimal('quoted_price', 18, 6);
            $table->string('quote_currency', 10);
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_cost_currency', 10);
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();
            $table->boolean('can_get_another_sms')->default(false);
            $table->unsignedSmallInteger('sms_received_count')->default(0);
            $table->unsignedInteger('poll_attempts')->default(0);
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('next_poll_at')->nullable();
            $table->boolean('risk_flag')->default(false);
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('cancel_allowed_at')->nullable();
            $table->timestamp('first_message_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_activation_ref'], 'na_provider_ref_unique');
            $table->index(['status', 'expires_at'], 'na_status_expires_idx');
            $table->index(['status', 'next_poll_at'], 'na_status_poll_idx');
            $table->index(['user_id', 'status'], 'na_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_activations');
    }
};
