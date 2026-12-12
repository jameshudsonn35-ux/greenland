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
        Schema::create('gift_option_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gift_id')->constrained('gifts')->cascadeOnDelete();
            $t->string('name', 60);
            $t->string('type', 20)->default('buttons');             // buttons | swatch | select
            $t->boolean('is_required')->default(true);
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
        Schema::dropIfExists('gift_option_groups');
    }
};
