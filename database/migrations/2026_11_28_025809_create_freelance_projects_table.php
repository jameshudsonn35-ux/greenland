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
        Schema::create('freelance_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->restrictOnDelete();
            $table->foreignId('freelancer_profile_id')->constrained('freelancer_profiles')->restrictOnDelete();
            $table->string('status', 30)->default('awaiting_requirements');
            $table->json('requirements')->nullable();
            $table->timestamp('requirements_submitted_at')->nullable();
            $table->timestamp('delivery_due_at')->nullable();
            $table->unsignedSmallInteger('included_revisions')->default(0);
            $table->unsignedSmallInteger('revisions_used')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'delivery_due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelance_projects');
    }
};
