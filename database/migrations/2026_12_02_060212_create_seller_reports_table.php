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
        Schema::create('seller_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('context', 20);
            $table->unsignedBigInteger('context_id');
            $table->string('reason', 40);
            $table->text('details')->nullable();
            $table->string('status', 24)->default('open');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['reporter_id', 'context', 'context_id'], 'seller_reports_reporter_subject_unique');
            $table->index(['seller_id', 'status', 'created_at'], 'seller_reports_seller_status_created_idx');
            $table->index(['status', 'created_at'], 'seller_reports_status_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_reports');
    }
};
