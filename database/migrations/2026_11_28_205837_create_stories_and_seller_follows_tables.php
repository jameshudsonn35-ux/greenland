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
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->text('caption')->nullable();
            $table->string('image_path')->nullable();
            $table->string('background', 120)->nullable();
            $table->string('link_url')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('published_at')->useCurrent();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index('expires_at');
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'published_at']);
        });

        Schema::create('story_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at')->useCurrent();

            $table->unique(['story_id', 'user_id']);
        });

        Schema::create('seller_follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'seller_profile_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_follows');
        Schema::dropIfExists('story_views');
        Schema::dropIfExists('stories');
    }
};
