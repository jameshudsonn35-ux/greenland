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
        Schema::create('freelance_project_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelance_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('freelance_project_milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('freelancer_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('status', 24)->default('submitted');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revision_requested_at')->nullable();
            $table->timestamps();

            $table->unique(['freelance_project_id', 'version'], 'freelance_deliverable_project_version_unique');
            $table->index(['freelance_project_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelance_project_deliverables');
    }
};
