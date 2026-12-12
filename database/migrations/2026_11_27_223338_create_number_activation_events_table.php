<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_activation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_activation_id')->nullable()->constrained('number_activations')->restrictOnDelete();
            $table->foreignId('number_rental_id')->nullable()->constrained('number_rentals')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->string('source', 20)->default('system');
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('reason_code', 60)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['number_activation_id', 'created_at'], 'nae_activation_created_idx');
            $table->index(['number_rental_id', 'created_at'], 'nae_rental_created_idx');
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_activation_events');
    }
};
