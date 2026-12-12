<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('p2p_assets', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 12)->unique();
            $table->string('name', 60);
            $table->string('type', 12)->default('coin');
            $table->displayMedia();
            $table->unsignedTinyInteger('decimals')->default(8);
            $table->decimal('min_qty', 36, 18)->default(0);
            $table->decimal('max_qty', 36, 18)->default(0);
            $table->string('risk', 8)->default('low');
            $table->string('peg_currency', 10)->nullable();
            $table->foreign('peg_currency')->references('code')->on('currencies')->nullOnDelete();
            $table->decimal('reference_usd', 24, 8)->nullable();
            $table->timestamp('reference_updated_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('p2p_networks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 60);
            $table->string('native_token', 12)->nullable();
            $table->displayMedia();
            $table->string('address_pattern', 300);
            $table->string('tx_pattern', 300);
            $table->string('explorer_tx_url', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('p2p_asset_networks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('p2p_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('p2p_network_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->nullable();
            $table->string('contract_address', 120)->nullable();
            $table->unsignedSmallInteger('min_confirmations')->default(1);
            $table->decimal('min_amount', 36, 18)->default(0);
            $table->string('fee_note', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['p2p_asset_id', 'p2p_network_id']);
        });

        Schema::create('p2p_merchants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status', 12)->default('pending');
            $table->string('display_name', 60);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 300)->nullable();
            $table->unsignedInteger('completed_count')->default(0);
            $table->unsignedInteger('cancelled_count')->default(0);
            $table->unsignedInteger('disputes_lost')->default(0);
            $table->unsignedInteger('positive_count')->default(0);
            $table->unsignedInteger('negative_count')->default(0);
            $table->unsignedBigInteger('release_seconds_total')->default(0);
            $table->unsignedInteger('release_samples')->default(0);
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('p2p_ads', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('side', 4)->default('sell');
            $table->foreignId('p2p_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('p2p_network_id')->constrained()->restrictOnDelete();
            $table->foreignId('p2p_asset_network_id')->constrained()->restrictOnDelete();
            $table->string('fiat_currency', 10);
            $table->foreign('fiat_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('price_type', 8)->default('fixed');
            $table->decimal('price', 24, 8);
            $table->decimal('total_qty', 36, 18);
            $table->decimal('reserved_qty', 36, 18)->default(0);
            $table->decimal('sold_qty', 36, 18)->default(0);
            $table->decimal('min_fiat_amount', 24, 8);
            $table->decimal('max_fiat_amount', 24, 8);
            $table->unsignedSmallInteger('fulfil_minutes')->default(30);
            $table->string('terms', 1000)->nullable();
            $table->string('auto_reply', 300)->nullable();
            $table->boolean('require_verified_buyer')->default(false);
            $table->string('status', 12)->default('active');
            $table->string('status_note', 300)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'side', 'p2p_asset_id', 'fiat_currency']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('p2p_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('order_id')->nullable()->unique()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->unique()->constrained('order_items')->nullOnDelete();
            $table->foreignId('p2p_ad_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('p2p_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('p2p_network_id')->constrained()->restrictOnDelete();
            $table->string('asset_symbol', 12);
            $table->string('network_code', 16);
            $table->string('contract_address', 120)->nullable();
            $table->unsignedSmallInteger('min_confirmations')->default(1);
            $table->string('fiat_currency', 10);
            $table->foreign('fiat_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('price', 24, 8);
            $table->decimal('quantity', 36, 18);
            $table->decimal('fiat_amount', 24, 8);
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->string('receive_address', 128);
            $table->string('status', 20)->default('awaiting_crypto');
            $table->string('tx_hash', 128)->nullable();
            $table->string('chain_status', 16)->default('unverified');
            $table->unsignedInteger('chain_confirmations')->default(0);
            $table->timestamp('chain_checked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirm_by')->nullable();
            $table->timestamp('crypto_sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('completed_by', 12)->nullable();
            $table->string('cancelled_by', 12)->nullable();
            $table->string('cancel_reason', 300)->nullable();
            $table->json('ad_snapshot')->nullable();
            $table->string('buyer_rating', 10)->nullable();
            $table->string('buyer_comment', 300)->nullable();
            $table->unsignedBigInteger('buyer_read_id')->default(0);
            $table->unsignedBigInteger('merchant_read_id')->default(0);
            $table->string('idempotency_key', 64);
            $table->timestamps();
            $table->unique(['buyer_id', 'idempotency_key']);
            $table->unique(['p2p_network_id', 'tx_hash']);
            $table->index(['buyer_id', 'status']);
            $table->index(['merchant_id', 'status']);
            $table->index(['status', 'expires_at']);
            $table->index(['status', 'confirm_by']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE p2p_ads ADD CONSTRAINT chk_p2p_ad_qty CHECK (reserved_qty >= 0 AND sold_qty >= 0 AND reserved_qty + sold_qty <= total_qty)');
            DB::statement('ALTER TABLE p2p_ads ADD CONSTRAINT chk_p2p_ad_limits CHECK (min_fiat_amount > 0 AND max_fiat_amount >= min_fiat_amount AND price > 0)');
            DB::statement('ALTER TABLE p2p_orders ADD CONSTRAINT chk_p2p_order_amounts CHECK (fiat_amount > 0 AND fee_amount >= 0 AND fee_amount < fiat_amount AND quantity > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('p2p_orders');
        Schema::dropIfExists('p2p_ads');
        Schema::dropIfExists('p2p_merchants');
        Schema::dropIfExists('p2p_asset_networks');
        Schema::dropIfExists('p2p_networks');
        Schema::dropIfExists('p2p_assets');
    }
};
