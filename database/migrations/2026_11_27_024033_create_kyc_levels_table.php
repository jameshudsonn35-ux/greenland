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
        Schema::create('kyc_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('level')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('requirements')->nullable();
            $table->string('provider', 30)->default('toden');
            $table->string('provider_workflow_id', 120)->nullable();
            $table->string('limit_currency', 10)->default('USD');
            $table->decimal('daily_deposit_limit', 24, 8)->nullable();
            $table->decimal('daily_withdrawal_limit', 24, 8)->nullable();
            $table->decimal('monthly_withdrawal_limit', 24, 8)->nullable();
            $table->boolean('can_deposit')->default(true);
            $table->boolean('can_withdraw')->default(false);
            $table->boolean('manual_fallback_enabled')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kyc_levels');
    }
};
