<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 30);                    // bank, mobile_money, paypal, provider_token
            $table->char('country_code', 2);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('account_type', 30)->nullable();

            // Encrypt at rest (model cast). Prefer provider-hosted tokens. Never store card numbers/CVV.
            $table->text('destination_ciphertext')->nullable();
            $table->string('provider_token')->nullable();
            $table->string('masked_display', 60);             // e.g. ****4821, shown in the UI
            $table->string('fingerprint', 64)->nullable();    // hash for duplicate/fraud detection
            $table->string('account_holder_name')->nullable();

            $table->string('status', 30)->default('unverified'); // unverified, verification_pending, verified, suspended, rejected, disabled, removed
            $table->boolean('is_default')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('cooling_off_until')->nullable(); // risk window for new destinations
            $table->timestamp('disabled_at')->nullable();
            $table->displayMedia();                              // bank/provider logo
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index('fingerprint');
        });

        Schema::create('payout_account_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_type', 20)->default('user'); // user, admin, system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 40);                      // added, changed, verified, suspended, removed, revealed
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('summary')->nullable();               // masked values only
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payout_account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_account_audits');
        Schema::dropIfExists('payout_accounts');
    }
};
