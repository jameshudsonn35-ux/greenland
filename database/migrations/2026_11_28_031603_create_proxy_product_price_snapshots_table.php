<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_product_price_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_product_id')->constrained('proxy_products')->restrictOnDelete();
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_currency', 10);
            $table->unsignedInteger('stock_count')->nullable();
            $table->timestamp('captured_at');
            $table->string('raw_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();   // append-only: no updated_at

            $table->index(['proxy_product_id', 'captured_at'], 'ppps_product_captured_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_product_price_snapshots');
    }
};