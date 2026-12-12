<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();          // e.g. paystack, stripe, toden, twilio
            $table->string('name');
            $table->string('website_url')->nullable();
            $table->string('docs_url')->nullable();
            $table->string('adapter_class')->nullable();   // must be allowlisted in config/providers.php
            $table->string('api_version', 30)->nullable();

            // unknown, healthy, degraded, unavailable, maintenance, credentials_invalid
            $table->string('health_status', 30)->default('unknown');
            $table->boolean('is_enabled')->default(false);       // disabled until verified
            $table->boolean('in_maintenance')->default(false);
            $table->timestamp('commercial_approved_at')->nullable(); // written ToS/resale confirmation
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_enabled', 'health_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('providers');
    }
};