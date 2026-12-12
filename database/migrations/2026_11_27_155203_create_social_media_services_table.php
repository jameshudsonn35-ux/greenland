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
        Schema::create('social_media_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('platform_id')->constrained('social_media_platforms')->restrictOnDelete();
            $table->string('service_type', 40);
            $table->json('allowed_target_types')->nullable();
            $table->boolean('refill_supported')->default(false);
            $table->boolean('cancel_supported')->default(false);
            $table->unsignedSmallInteger('guarantee_days')->nullable();
            $table->text('quality_notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['platform_id', 'service_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('social_media_services');
    }
};
