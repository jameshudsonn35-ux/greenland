<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only log of sign-in attempts. Identifiers are keyed hashes, never raw IPs or emails.
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_hash', 64);
            $table->string('subnet_hash', 64)->nullable();
            $table->string('email_hash', 64)->nullable();
            $table->string('outcome', 20);                      // success, failed, blocked, error
            $table->string('reason', 60)->nullable();           // wrong_password, unknown_user, locked, honeypot, rate_limited ...
            $table->string('captcha_provider', 40)->nullable();
            $table->string('country_hint', 2)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ip_hash', 'created_at']);
            $table->index('subnet_hash');
            $table->index(['email_hash', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['outcome', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};