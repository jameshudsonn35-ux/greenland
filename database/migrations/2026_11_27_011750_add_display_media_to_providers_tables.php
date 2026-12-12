<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', fn (Blueprint $t) => $t->displayMedia());
        Schema::table('provider_capabilities', fn (Blueprint $t) => $t->displayMedia()); // e.g. "Pay with card" icon
    }

    public function down(): void
    {
        $cols = ['media_type', 'image', 'image_alt', 'icon', 'glyph', 'color'];
        Schema::table('providers', fn (Blueprint $t) => $t->dropColumn($cols));
        Schema::table('provider_capabilities', fn (Blueprint $t) => $t->dropColumn($cols));
    }
};