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
        Schema::create('fx_provider_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fx_provider_id')->constrained('fx_providers')->cascadeOnDelete();
            $table->string('environment', 20)->default('sandbox');
            $table->json('credential_refs');
            $table->unsignedInteger('secret_version')->default(1);
            $table->string('status', 30)->default('unverified');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();

            $table->unique(['fx_provider_id', 'environment']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fx_provider_credentials');
    }
};
