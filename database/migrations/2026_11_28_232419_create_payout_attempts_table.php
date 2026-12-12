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
        Schema::create('payout_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_gateway_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('attempt_no');
            $table->string('status', 20)->default('started');
            $table->string('provider_reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('safe_error_code', 60)->nullable();
            $table->char('request_hash', 64)->nullable();
            $table->char('response_hash', 64)->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['withdrawal_id', 'attempt_no']);
            $table->unique(['provider_id', 'provider_reference'], 'payout_attempt_provider_ref_unique');
            $table->index(['withdrawal_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payout_attempts');
    }
};
