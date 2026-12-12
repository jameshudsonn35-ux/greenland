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
        Schema::create('registration_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('ip_hash', 64);
            $table->string('subnet_hash', 64)->nullable();
            $table->string('email_hash', 64)->nullable();
            $table->string('outcome', 20);                       // success, rejected, blocked, error
            $table->string('reason', 60)->nullable();            // honeypot, too_fast, captcha_failed, rate_limited, validation ...
            $table->string('captcha_provider', 40)->nullable();
            $table->string('country_hint', 2)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ip_hash', 'created_at']);
            $table->index('subnet_hash');
            $table->index('email_hash');
            $table->index(['outcome', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_attempts');
    }
};
