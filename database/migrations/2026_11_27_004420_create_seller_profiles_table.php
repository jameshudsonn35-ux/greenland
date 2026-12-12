<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('bio')->nullable();
            $table->displayMedia();                        // store logo or icon
            $table->string('banner_image')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->json('social_links')->nullable();

            $table->string('status', 30)->default('draft'); // draft, pending_verification, active, suspended
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();

            // Cached stats (derived; refreshed by jobs)
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('completed_orders_count')->default(0);
            $table->unsignedInteger('cancelled_orders_count')->default(0);
            $table->unsignedTinyInteger('reliability_score')->default(0);
            $table->unsignedTinyInteger('response_rate')->default(0);
            $table->timestamp('last_seen_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
    }
};
