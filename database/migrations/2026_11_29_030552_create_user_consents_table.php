<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Append-only proof of what each user agreed to, and when.
        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);                          // terms, privacy, age_confirmation, marketing
            $table->string('version', 30)->nullable();
            $table->boolean('granted')->default(true);
            $table->string('source', 30)->default('registration');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['user_id', 'type', 'recorded_at']);
        });  
    }

    public function down(): void
    { 
        Schema::dropIfExists('user_consents');
    }
};