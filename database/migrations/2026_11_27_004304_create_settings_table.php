<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 30)->default('text');
            $table->string('group', 40)->default('general');
            $table->string('label');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('options')->nullable();
            $table->string('rules')->nullable();
            $table->text('default_value')->nullable();

            // Additions: protect sensitive settings and track who changed them
            $table->boolean('is_sensitive')->default(false);      // needs a special permission to edit
            $table->boolean('is_locked')->default(false);         // read-only in admin UI
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->timestamps();

            $table->index(['group', 'sort_order']);
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
