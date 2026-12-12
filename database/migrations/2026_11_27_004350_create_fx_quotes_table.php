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
        // Immutable transaction quote. Once consumed, never rewritten.
        Schema::create('fx_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('quote_uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('base_currency', 10);
            $table->string('quote_currency', 10);
            $table->foreign('base_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->foreign('quote_currency')->references('code')->on('currencies')->cascadeOnUpdate();

            $table->decimal('base_amount', 24, 8);
            $table->decimal('quote_amount', 24, 8);
            $table->decimal('rate', 24, 12);
            $table->string('rate_convention', 30)->default('quote_per_base');
            $table->foreignId('fx_provider_id')->nullable()->constrained('fx_providers')->nullOnDelete();
            $table->decimal('markup_percent', 10, 6)->default(0); // spread, must be disclosed to the user
            $table->decimal('fee_amount', 24, 8)->default(0);
            $table->timestamp('rate_observed_at')->nullable();
            $table->timestamp('expires_at');
            $table->string('status', 20)->default('active');    // draft, active, expired, consumed, canceled
            $table->string('purpose', 30);                      // display, checkout, deposit, withdrawal, refund, seller_settlement
            $table->nullableMorphs('quotable');                 // linked order/deposit/withdrawal
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'purpose']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fx_quotes');
    }
};
