<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->string('campaign', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('uses_count')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_attributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete(); // one referrer per user
            $table->string('source', 40)->nullable();
            $table->string('ip_hash', 64)->nullable();            // hashed for self-referral/abuse checks
            $table->string('device_hash', 64)->nullable();
            $table->string('status', 20)->default('attributed');  // attributed, qualified, rejected
            $table->string('rejection_reason')->nullable();
            $table->timestamp('attributed_at');
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });

        Schema::create('referral_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_attribution_id')->constrained()->cascadeOnDelete();
            $table->string('qualification_type', 40);             // first_completed_order, seller_verified ...
            $table->nullableMorphs('reference');                  // the qualifying order/verification
            $table->string('qualification_ref', 100)->unique();   // prevents counting the same event twice
            $table->string('status', 20)->default('confirmed');   // confirmed, reversed
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversal_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_qualification_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->decimal('amount', 24, 8);
            $table->string('status', 20)->default('pending');     // pending, approved, paid, reversed
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
        Schema::dropIfExists('referral_qualifications');
        Schema::dropIfExists('referral_attributions');
        Schema::dropIfExists('referral_codes');
    }
};