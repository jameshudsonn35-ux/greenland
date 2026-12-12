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
         Schema::create('currency_settings', function (Blueprint $table) {
            $table->id();
            $table->string('currency_code', 10)->unique();
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();

            $table->boolean('enabled_for_display')->default(true);
            $table->boolean('enabled_for_deposit')->default(false);
            $table->boolean('enabled_for_withdrawal')->default(false);
            $table->boolean('enabled_for_checkout')->default(false);
            $table->boolean('enabled_for_seller_earnings')->default(false);
            $table->boolean('enabled_for_refunds')->default(false);

            $table->decimal('minimum_deposit', 24, 8)->nullable();
            $table->decimal('maximum_deposit', 24, 8)->nullable();
            $table->decimal('minimum_withdrawal', 24, 8)->nullable();
            $table->decimal('maximum_withdrawal', 24, 8)->nullable();
            $table->json('deposit_fee_rule')->nullable();
            $table->json('withdrawal_fee_rule')->nullable();
            $table->unsignedTinyInteger('display_precision')->default(2);
            $table->unsignedTinyInteger('transaction_precision')->default(2);
            $table->boolean('in_maintenance')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_settings');
    }
};
