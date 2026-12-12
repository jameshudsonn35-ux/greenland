<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_default_changes', function (Blueprint $table) {
            $table->id();
            $table->string('capability', 40);
            $table->string('country_code', 3)->default('*');
            $table->foreignId('from_provider_id')->nullable()->constrained('providers')->nullOnDelete();
            $table->foreignId('to_provider_id')->constrained('providers')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('reason');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['capability', 'country_code', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_default_changes');
    }
};