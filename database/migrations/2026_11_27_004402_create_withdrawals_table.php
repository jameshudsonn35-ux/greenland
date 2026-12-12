<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('payout_account_id')->constrained()->restrictOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('requested_amount', 24, 8);
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->decimal('net_amount', 24, 8);
            $table->foreignId('fx_quote_id')->nullable()->constrained('fx_quotes')->nullOnDelete();

            $table->string('status', 40)->default('requested');
            $table->string('risk_state', 20)->default('none');       // none, review, cleared, flagged
            $table->unsignedSmallInteger('risk_score')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('second_approved_by')->nullable()->constrained('admins')->nullOnDelete(); // dual approval over threshold
            $table->timestamp('approved_at')->nullable();
            $table->string('review_reason')->nullable();

            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_reference', 120)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->json('destination_snapshot')->nullable();        // masked/tokenized snapshot at request time
            $table->foreignId('reserve_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->foreignId('payout_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_reference'], 'withdrawal_provider_ref_unique');
            $table->index(['user_id', 'status']);
            $table->index(['status', 'risk_state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};