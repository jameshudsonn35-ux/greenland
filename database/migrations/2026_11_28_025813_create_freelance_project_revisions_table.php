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
        Schema::create('freelance_project_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelance_project_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('revision_number');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('request');
            $table->string('status', 20)->default('requested');
            $table->text('response')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['freelance_project_id', 'revision_number'], 'fp_revision_number_unique');
            $table->index(['freelance_project_id', 'status'], 'fp_revision_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelance_project_revisions');
    }
};
