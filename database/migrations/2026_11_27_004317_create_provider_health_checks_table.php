<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_health_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('capability', 40)->nullable();
            $table->string('check_type', 30)->default('ping');
            $table->string('status', 30);                       // healthy, degraded, unavailable, credentials_invalid
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('safe_error_code', 60)->nullable();  // never raw provider responses or secrets
            $table->timestamp('checked_at')->useCurrent();

            $table->index(['provider_id', 'checked_at']);
            $table->index(['provider_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_health_checks');
    }
};