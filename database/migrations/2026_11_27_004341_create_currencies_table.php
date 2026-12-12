<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();       // ISO 4217 where applicable
            $table->string('name');
            $table->string('symbol', 8);
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_fiat')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->displayMedia();                      // flag image, icon or glyph
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        }); 
    }

    public function down(): void
    { 
        Schema::dropIfExists('currencies');
    }
};