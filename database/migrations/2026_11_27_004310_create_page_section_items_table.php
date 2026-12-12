<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_section_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('page_section_id')->constrained()->cascadeOnDelete();

            $table->string('title')->nullable();
            $table->text('subtitle')->nullable();

            $table->enum('media_type', ['image', 'icon', 'glyph', 'none'])->nullable();
            $table->string('image')->nullable();       // external URL fallback
            $table->string('icon', 60)->nullable();    // heroicon name
            $table->string('glyph', 8)->nullable();    // 01, ✓, ●, etc.
            $table->string('color', 30)->nullable();   // brand colour hint

            $table->json('data')->nullable();          // button URL, price, duration, etc.

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['page_section_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_section_items');
    }
};