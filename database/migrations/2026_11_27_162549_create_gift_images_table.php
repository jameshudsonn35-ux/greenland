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
         Schema::create('gift_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gift_id')->constrained('gifts')->cascadeOnDelete();
            $t->string('path');
            $t->string('alt', 160)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['gift_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_images');
    }
};
