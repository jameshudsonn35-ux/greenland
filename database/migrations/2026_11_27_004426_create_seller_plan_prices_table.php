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
       
        Schema::create('seller_plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_plan_id')->constrained()->cascadeOnDelete();
            $table->string('billing_cycle', 20);                   // monthly, yearly
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('amount', 24, 8);
            $table->boolean('is_active')->default(true);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->timestamps();

            $table->index(['seller_plan_id', 'billing_cycle', 'currency_code', 'is_active'], 'plan_price_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_plan_prices');
    }
};
