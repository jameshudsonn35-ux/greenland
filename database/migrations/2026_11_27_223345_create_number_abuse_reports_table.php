<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_abuse_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('number_activation_id')->nullable()->constrained('number_activations')->nullOnDelete();
            $table->foreignId('number_rental_id')->nullable()->constrained('number_rentals')->nullOnDelete();
            $table->string('reported_by_type', 40);
            $table->unsignedBigInteger('reported_by_id');
            $table->string('category', 40);
            $table->string('status', 24)->default('open');
            $table->text('notes')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'nar_status_created_idx');
            $table->index(['user_id', 'status'], 'nar_user_status_idx');
            $table->index(['reported_by_type', 'reported_by_id'], 'nar_reporter_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_abuse_reports');
    }
};
