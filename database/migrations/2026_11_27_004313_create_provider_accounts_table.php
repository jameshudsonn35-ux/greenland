<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('environment', 20)->default('sandbox'); // sandbox | production
            $table->string('label')->nullable();

            // Maps logical credential names to ENV VARIABLE NAMES, never values.
            // Example: {"secret_key":"PAYSTACK_SECRET_KEY","public_key":"PAYSTACK_PUBLIC_KEY"}
            $table->json('credential_refs');
            $table->string('webhook_secret_ref')->nullable();      // env var name, e.g. PAYSTACK_WEBHOOK_SECRET
            $table->unsignedInteger('secret_version')->default(1); // bump after rotating the .env value
            $table->string('status', 30)->default('unverified');   // unverified, valid, invalid, revoked
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_rotated_at')->nullable();

            $table->timestamps();

            $table->unique(['provider_id', 'environment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_accounts');
    }
};