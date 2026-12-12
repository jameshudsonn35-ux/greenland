<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete(); // NULL = operated by Greenland
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('summary', 300)->nullable();
            $table->longText('description')->nullable();
            $table->displayMedia();                                   // main logo/icon/image of the service
            $table->string('platform', 60)->nullable();               // Instagram, Telegram, Amazon ...

            // instant_stock, manual, provider_api, subscription_activation, milestone, admin_project
            $table->string('fulfillment_mode', 30)->default('manual');
            $table->string('delivery_estimate', 60)->nullable();
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('max_quantity')->nullable();

            $table->decimal('price', 24, 8);
            $table->decimal('compare_at_price', 24, 8)->nullable();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->unsignedInteger('stock_quantity')->nullable();    // NULL = not stock-limited

            $table->string('status', 20)->default('draft');           // draft, pending_review, active, paused, sold_out, rejected, archived
            $table->boolean('is_featured')->default(false);
            $table->string('badge', 40)->nullable();
            $table->text('terms')->nullable();
            $table->json('attributes')->nullable();

            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('sales_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id', 'published_at']);
            $table->index(['seller_id', 'status']);
            $table->index(['is_featured', 'status']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');                                   // "12 Months", "$100 card", "Residential 5GB"
            $table->string('sku', 80)->nullable()->unique();
            $table->decimal('price', 24, 8);
            $table->unsignedInteger('stock_quantity')->nullable();
            $table->displayMedia();
            $table->json('attributes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'is_active', 'sort_order']);
        });

        Schema::create('product_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('image');            // image, video
            $table->string('path');
            $table->string('alt')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_attribute_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'category_attribute_id'], 'product_attr_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_media');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};