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
        Schema::create('gift_card_brands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->string('category', 40)->default('retail');
            $table->displayMedia();
            $table->json('supported_currencies')->nullable();
            $table->json('supported_types')->nullable();
            $table->text('redemption_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('gift_card_offers', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('gift_card_brand_id')->constrained()->restrictOnDelete();
            $table->string('type', 12)->default('sell');
            $table->string('card_type', 20)->default('ecode');
            $table->string('card_currency', 10);
            $table->foreign('card_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('card_region', 64)->nullable();
            $table->string('pay_currency', 10);
            $table->foreign('pay_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('rate', 24, 8);
            $table->decimal('total_amount', 36, 18);
            $table->decimal('available_amount', 36, 18);
            $table->decimal('reserved_amount', 36, 18)->default(0);
            $table->decimal('sold_amount', 36, 18)->default(0);
            $table->decimal('min_amount', 36, 18)->default(0);
            $table->decimal('max_amount', 36, 18)->nullable();
            $table->unsignedSmallInteger('payment_window_minutes')->default(30);
            $table->text('terms')->nullable();
            $table->text('auto_reply')->nullable();
            $table->boolean('requires_verified_counterparty')->default(false);
            $table->string('status', 20)->default('pending_review');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('completed_orders_count')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'type', 'gift_card_brand_id']);
            $table->index(['user_id', 'status']);
            $table->index(['pay_currency', 'rate']);
        });

        Schema::create('gift_card_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('gift_card_offer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('brand_name', 120);
            $table->string('card_type', 20);
            $table->string('card_currency', 10);
            $table->foreign('card_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('card_region', 64)->nullable();
            $table->decimal('card_amount', 36, 18);
            $table->decimal('rate', 24, 8);
            $table->string('pay_currency', 10);
            $table->foreign('pay_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->timestamp('payment_expires_at')->nullable();
            $table->timestamp('funded_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('auto_release_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 300)->nullable();
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['payment_expires_at']);
            $table->index(['auto_release_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_card_orders');
        Schema::dropIfExists('gift_card_offers');
        Schema::dropIfExists('gift_card_brands');
    }
};
