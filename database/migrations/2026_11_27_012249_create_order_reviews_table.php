<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('service_type', 30)->nullable();
            $table->unsignedTinyInteger('rating');                   // 1-5, validated in the Form Request
            $table->text('comment')->nullable();
            $table->boolean('is_verified_purchase')->default(true);
            $table->boolean('is_visible')->default(true);
            $table->text('seller_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'reviewer_id']);
            $table->index(['seller_id', 'is_visible']);
            $table->index(['product_id', 'is_visible']);
            $table->index(['seller_id', 'service_type', 'is_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_reviews');
    }
};
