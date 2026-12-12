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
        Schema::create('gifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gift_category_id')->constrained('gift_categories')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->string('sku', 64)->nullable()->unique();
            $t->string('short_description', 255)->nullable();
            $t->text('description')->nullable();
            $t->string('image_path')->nullable();

            $t->string('currency_code', 10);
            $t->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $t->unsignedBigInteger('price_minor');                 // base price (before option price changes)
            $t->unsignedBigInteger('compare_at_minor')->nullable(); // "was" price, display only

            $t->string('badge', 20)->nullable();                    // new | best_seller | limited
            $t->boolean('is_active')->default(true);
            $t->boolean('is_featured')->default(false);
            $t->integer('stock_quantity')->nullable();              // null = unlimited
            $t->unsignedSmallInteger('max_per_order')->default(10);

            // Delivery rules
            $t->unsignedBigInteger('delivery_fee_minor')->default(0);
            $t->string('delivery_fee_per', 10)->default('order');   // order | item
            $t->unsignedBigInteger('free_delivery_over_minor')->nullable();
            $t->unsignedSmallInteger('delivery_min_days')->default(2);
            $t->unsignedSmallInteger('delivery_max_days')->default(5);
            $t->json('delivery_countries')->nullable();             // ISO2 list; null = every supported country
            $t->text('delivery_notes')->nullable();

            $t->unsignedInteger('sold_count')->default(0);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();

            $t->index(['is_active', 'gift_category_id', 'sort_order']);
            $t->index(['is_active', 'price_minor']);
            $t->index(['is_active', 'sold_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gifts');
    }
};
