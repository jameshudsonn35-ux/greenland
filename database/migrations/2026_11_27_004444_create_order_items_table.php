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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('gift_id')->nullable()->constrained('gifts')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('provider_service_mapping_id')->nullable()->constrained()->nullOnDelete();

            // Snapshots so history never changes if the product is edited later
            $table->string('title_snapshot');
            $table->string('image_snapshot')->nullable();
            $table->string('icon_snapshot', 60)->nullable();
            $table->string('glyph_snapshot', 8)->nullable();

            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 24, 8);
            $table->decimal('line_total', 24, 8);
            $table->string('currency_code', 10);
            $table->string('fulfillment_mode', 30);
            $table->string('target')->nullable();                    // public URL/username (never passwords)
            $table->json('options')->nullable();
            $table->string('status', 30)->default('pending');
            $table->decimal('supplier_cost', 24, 8)->nullable();     // cost and margin recorded at order time
            $table->string('supplier_currency', 10)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['gift_id', 'status'], 'order_items_gift_status_idx');
        });

        Schema::create('order_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('content_ciphertext')->nullable();
            $table->text('delivery_note')->nullable();
            $table->json('evidence')->nullable();
            $table->json('metadata')->nullable();
            $table->string('visibility', 20)->default('buyer_only');
            $table->timestamp('delivered_at');
            $table->timestamp('first_revealed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('retention_until')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('product_stock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->text('content_ciphertext');
            $table->string('fingerprint', 64)->unique();
            $table->string('status', 20)->default('available');
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('reserved_until')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'product_variant_id', 'status'], 'stock_pick_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stock_items');
        Schema::dropIfExists('order_deliveries');
        Schema::dropIfExists('order_items');
    }
};
