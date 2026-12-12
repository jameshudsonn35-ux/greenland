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
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->string('support_hours', 80)->nullable();
            $table->string('announcement', 200)->nullable();
            $table->text('policies')->nullable();
            $table->boolean('is_away')->default(false);
            $table->date('away_until')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'support_hours',
                'announcement',
                'policies',
                'is_away',
                'away_until',
            ]);
        });
    }
};
