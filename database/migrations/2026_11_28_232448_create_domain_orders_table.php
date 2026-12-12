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
        Schema::create('domain_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('domain_name', 253);
            $table->string('status', 30)->default('pending');
            $table->unsignedTinyInteger('registration_period_years')->default(1);
            $table->string('provider_reference', 160)->nullable();
            $table->json('name_servers')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('transfer_started_at')->nullable();
            $table->timestamp('last_provider_sync_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_reference'], 'domain_order_provider_ref_unique');
            $table->index(['domain_name', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('domain_orders');
    }
};
