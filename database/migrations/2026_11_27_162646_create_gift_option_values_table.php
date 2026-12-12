<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gift_option_values', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gift_option_group_id')->constrained('gift_option_groups')->cascadeOnDelete();
            $t->string('label', 80);
            $t->bigInteger('price_delta_minor')->default(0);        // added to the unit price (can be negative)
            $t->string('hex_color', 7)->nullable();                 // swatches
            $t->boolean('is_default')->default(false);
            $t->boolean('is_available')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['gift_option_group_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_option_values');
    }
};
