<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_order_id')->constrained('proxy_orders')->restrictOnDelete();
            $table->string('event_type', 40);                // ProxyEventType
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->string('source', 20)->default('system'); // ProxyEventSource
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('provider_raw_status', 120)->nullable();
            $table->string('reason_code', 60)->nullable();
            $table->json('metadata')->nullable();            // redacted: never store credentials here
            $table->timestamp('created_at')->useCurrent();   // append-only: no updated_at

            $table->index(['proxy_order_id', 'created_at'], 'poe_order_created_idx');
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_order_events');
    }
};