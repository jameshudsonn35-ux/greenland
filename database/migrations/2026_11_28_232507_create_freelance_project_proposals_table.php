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
        Schema::create('freelance_project_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelance_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 24)->default('draft');
            $table->text('scope');
            $table->decimal('amount', 24, 8);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->unsignedSmallInteger('delivery_days');
            $table->unsignedSmallInteger('included_revisions')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();

            $table->unique(['freelance_project_id', 'version'], 'freelance_proposal_project_version_unique');
            $table->index(['freelance_project_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelance_project_proposals');
    }
};
