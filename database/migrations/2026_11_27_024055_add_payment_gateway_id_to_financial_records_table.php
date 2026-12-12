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
        foreach (['deposits', 'withdrawals', 'payment_intents', 'payment_attempts', 'refunds', 'payment_webhook_events'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('payment_gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['payment_webhook_events', 'refunds', 'payment_attempts', 'payment_intents', 'withdrawals', 'deposits'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('payment_gateway_id');
            });
        }
    }
};
