<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_activation_id')->nullable()->constrained('number_activations')->restrictOnDelete();
            $table->foreignId('number_rental_id')->nullable()->constrained('number_rentals')->restrictOnDelete();
            $table->string('provider_message_ref', 120)->nullable();
            $table->string('source', 20);
            $table->text('sender')->nullable();
            $table->text('message_body')->nullable();
            $table->text('code')->nullable();
            $table->string('content_hash', 64);
            $table->timestamp('received_at');
            $table->timestamp('retention_expires_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['number_activation_id', 'content_hash'], 'nm_activation_hash_unique');
            $table->unique(['number_rental_id', 'content_hash'], 'nm_rental_hash_unique');
            $table->index(['number_activation_id', 'received_at'], 'nm_activation_received_idx');
            $table->index(['number_rental_id', 'received_at'], 'nm_rental_received_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_messages');
    }
};
