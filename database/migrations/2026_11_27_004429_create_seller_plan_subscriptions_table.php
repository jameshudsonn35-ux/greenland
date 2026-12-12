<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_plan_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_plan_price_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('trialing'); // trialing, active, past_due, grace, canceled, expired

            // Historical terms snapshot, so later price/commission changes never rewrite this subscription
            $table->string('billing_cycle', 20);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('amount', 24, 8);
            $table->decimal('commission_rate_snapshot', 7, 4);
            $table->unsignedInteger('plan_version');

            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('provider_subscription_ref', 120)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'current_period_end']);
        });

        Schema::create('seller_subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('number', 40)->unique();
            $table->foreignId('seller_plan_subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('amount', 24, 8);
            $table->decimal('tax_amount', 24, 8)->default(0);
            $table->string('status', 20)->default('open');  // open, paid, failed, void
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at']);
        }); 
        
        Schema::create('seller_usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('feature_key', 60);
            $table->string('period_key', 20);           // 2026-11 or "lifetime"
            $table->unsignedBigInteger('used')->default(0);
            $table->unsignedBigInteger('reserved')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'feature_key', 'period_key'], 'usage_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_usage_records'); 
        Schema::dropIfExists('seller_subscription_invoices');
        Schema::dropIfExists('seller_plan_subscriptions');
    }
};