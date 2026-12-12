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
       Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Identity
            $table->string('slug')->unique();              // terms-of-service
            $table->string('title');                       // Terms of Service
            $table->string('subtitle')->nullable();        // short tagline under the title
            $table->string('summary', 500)->nullable();    // meta description and intro

            // Versioning — critical for legal proof
            $table->string('version', 20)->default('1.0');
            $table->date('effective_date');
            $table->date('last_reviewed_at')->nullable();

            // Content
            $table->longText('content');
            $table->enum('content_format', ['markdown', 'html'])->default('markdown');

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            // Publication
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();

            // Display
            $table->boolean('show_in_footer')->default(true);
            $table->string('footer_label')->nullable();    // short label if title is long
            $table->unsignedSmallInteger('sort_order')->default(0);

            // Acceptance requirements — drives the signup/checkout gating
            $table->boolean('requires_acceptance')->default(false);
            $table->boolean('acceptance_required_at_signup')->default(false);
            $table->boolean('acceptance_required_at_deposit')->default(false);

            // Localisation
            $table->string('locale', 8)->default('en');

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'published_at']);
            $table->index(['show_in_footer', 'sort_order']);
            $table->index('locale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
