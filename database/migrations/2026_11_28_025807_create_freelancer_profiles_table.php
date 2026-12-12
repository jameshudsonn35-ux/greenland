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
        Schema::create('freelancer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('display_name', 80);
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->foreign('country_code')->references('iso2')->on('countries')->cascadeOnUpdate()->nullOnDelete();
            $table->displayMedia();
            $table->json('skills')->nullable();
            $table->json('languages')->nullable();
            $table->json('portfolio_links')->nullable();
            $table->string('status', 24)->default('draft');
            $table->boolean('is_accepting_orders')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_accepting_orders']);
            $table->index(['country_code', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelancer_profiles');
    }
};
