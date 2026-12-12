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
        Schema::table('dispute_decisions', function (Blueprint $table) {
            $table->decimal('released_asset_amount', 36, 18)->nullable()->after('release_amount');
            $table->string('released_asset_symbol', 12)->nullable()->after('released_asset_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispute_decisions', function (Blueprint $table) {
            $table->dropColumn(['released_asset_amount', 'released_asset_symbol']);
        });
    }
};
