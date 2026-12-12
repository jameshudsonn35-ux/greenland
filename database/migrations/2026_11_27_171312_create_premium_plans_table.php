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
        Schema::create('premium_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('premium_service_id')->constrained('premium_services')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('code', 100);
            $table->string('slug', 180)->nullable()->unique();
            $table->text('description')->nullable();

            $table->unsignedSmallInteger('duration_value');
            $table->string('duration_unit', 20);
            $table->string('duration_label', 80);

            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('price', 24, 8);
            $table->decimal('original_price', 24, 8)->nullable();
            $table->decimal('service_fee', 24, 8)->default(0);

            $table->string('fulfillment_method', 50)->nullable();
            $table->json('recipient_fields');
            $table->json('supported_regions')->nullable();
            $table->json('eligibility_rules')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedInteger('estimated_fulfillment_minutes')->nullable();
            $table->unsignedSmallInteger('max_quantity')->default(1);

            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['premium_service_id', 'code']);
            $table->index(['premium_service_id', 'is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('premium_plans');
    }
};
