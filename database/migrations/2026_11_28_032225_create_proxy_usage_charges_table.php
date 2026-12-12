<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_usage_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_order_id')->constrained('proxy_orders')->restrictOnDelete();
            $table->string('charge_type', 20);               // ProxyChargeType
            $table->string('status', 20)->default('pending'); // ProxyChargeStatus
            $table->decimal('quantity', 12, 3)->nullable();  // GB added or IPs renewed
            $table->decimal('amount', 18, 6);
            $table->string('currency', 10);
            $table->decimal('provider_cost', 18, 6)->nullable();
            $table->string('provider_cost_currency', 10)->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('reason')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'puc_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_usage_charges');
    }
};