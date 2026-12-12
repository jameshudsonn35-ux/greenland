<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_capabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();

            // payment, payout, kyc, sms_verify, sms_notify, email, social_engagement,
            // temporary_number, proxy, esim, topup, gift, domain, fx_rates, ai_support
            $table->string('capability', 40);
            $table->string('country_code', 3)->default('*');   // '*' = all countries
            $table->string('currency_code', 10)->nullable();

            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_default')->default(false);

            // Database-level guarantee of ONE default per capability+country.
            // Set to "capability:country" when default, NULL otherwise (NULLs may repeat in a unique index).
            $table->string('default_slot', 60)->nullable()->unique();

            $table->unsignedSmallInteger('priority')->default(100); // lower number = tried first as fallback
            $table->json('restrictions')->nullable();
            $table->timestamp('checked_at')->nullable();

            $table->timestamps();

            $table->unique(['provider_id', 'capability', 'country_code']);
            $table->index(['capability', 'country_code', 'is_enabled', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_capabilities');
    }
};