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
        Schema::create('order_tax_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('tax_code', 60)->nullable();
            $table->string('jurisdiction_code', 60)->nullable();
            $table->decimal('rate', 9, 6);
            $table->decimal('taxable_amount', 24, 8);
            $table->decimal('tax_amount', 24, 8);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('calculation_source', 30);
            $table->string('provider_reference', 160)->nullable();
            $table->json('calculation_snapshot')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'order_item_id']);
            $table->index(['jurisdiction_code', 'tax_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_tax_lines');
    }
};
