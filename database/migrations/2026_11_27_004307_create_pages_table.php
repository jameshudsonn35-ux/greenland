<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image')->nullable();

            // Static (fully seeded) or dynamic (pulls from another source)
            $table->enum('type', ['static', 'dynamic'])->default('static');
            $table->string('template', 40)->default('default'); // allowlisted Blade template key

            // Page-level content only (not sections)
            $table->json('content')->nullable();

            // Ordered list of section IDs (soft ordering; page_sections.sort_order is the source of truth)
            $table->json('sections_id')->nullable();

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->json('meta_keywords')->nullable();
            $table->boolean('no_index')->default(false);

            // Navigation
            $table->boolean('show_in_navigation')->default(false);
            $table->boolean('show_in_footer')->default(false);
            $table->unsignedSmallInteger('nav_order')->default(0);

            // Publishing
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();

            // Audit (admins, not customers)
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'published_at']);
            $table->index('show_in_navigation');
            $table->index('show_in_footer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};