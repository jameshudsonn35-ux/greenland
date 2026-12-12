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
        Schema::create('registration_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);                          // email_domain, ip_hash, subnet_hash
            $table->string('value', 190);
            $table->string('reason', 120)->nullable();
            $table->string('source', 30)->default('manual');     // seed, manual, auto
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['kind', 'value']);
            $table->index(['kind', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_blocks');
    }
};
