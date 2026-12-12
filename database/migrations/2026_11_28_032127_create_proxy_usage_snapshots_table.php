<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_order_id')->constrained('proxy_orders')->restrictOnDelete();
            $table->unsignedBigInteger('traffic_used_bytes');
            $table->unsignedBigInteger('requests_total')->nullable();
            $table->string('source', 20)->default('poller'); // ProxyEventSource
            $table->timestamp('captured_at');
            $table->timestamp('created_at')->useCurrent();   // append-only: no updated_at

            $table->index(['proxy_order_id', 'captured_at'], 'pus_order_captured_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_usage_snapshots');
    }
};