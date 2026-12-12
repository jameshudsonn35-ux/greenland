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
        
        Schema::create('provider_price_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_service_mapping_id')->constrained()->cascadeOnDelete();
            $table->decimal('provider_cost', 24, 8);
            $table->string('currency_code', 10);
            $table->string('raw_service_hash', 64)->nullable();
            $table->timestamp('captured_at')->useCurrent();

            $table->index(['provider_service_mapping_id', 'captured_at'], 'price_snapshot_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_price_snapshots');
    }
};
