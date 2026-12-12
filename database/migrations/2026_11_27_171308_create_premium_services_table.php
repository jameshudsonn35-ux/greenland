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
        Schema::create('premium_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('premium_category_id')->nullable()->constrained('premium_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->string('code', 100)->unique();
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();
            $table->displayMedia();
            $table->json('supported_identifier_types')->nullable();
            $table->json('eligibility_rules')->nullable();
            $table->text('restrictions')->nullable();
            $table->json('activation_guide')->nullable();
            $table->string('fulfillment_method', 50)->default('manual_fulfillment');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'premium_category_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('premium_services');
    }
};
