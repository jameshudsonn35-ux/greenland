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
        Schema::table('provider_service_mappings', function (Blueprint $table) {
            $table->foreignId('premium_plan_id')
                ->nullable()
                ->after('gift_id')
                ->constrained('premium_plans')
                ->cascadeOnDelete();
            $table->unsignedInteger('priority')->default(100)->after('is_active');

            $table->index(
                ['premium_plan_id', 'is_active', 'policy_status', 'test_status', 'priority'],
                'provider_mapping_premium_lookup_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('provider_service_mappings', function (Blueprint $table) {
            $table->dropIndex('provider_mapping_premium_lookup_idx');
            $table->dropConstrainedForeignId('premium_plan_id');
            $table->dropColumn('priority');
        });
    }
};
