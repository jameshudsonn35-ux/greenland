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
        Schema::create('gift_delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_delivery_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status', 30)->nullable();
            $table->string('status', 30);
            $table->string('source', 20)->default('system');
            $table->string('actor_type', 20)->default('system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('provider_status', 60)->nullable();
            $table->string('provider_event_reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['gift_delivery_id', 'provider_event_reference'], 'gift_delivery_provider_event_unique');
            $table->index(['gift_delivery_id', 'occurred_at'], 'gift_delivery_events_timeline_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_delivery_events');
    }
};
