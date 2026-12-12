<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->displayMedia();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->decimal('commission_rate', 7, 4)->default(0);  // percent, e.g. 10.0000
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedSmallInteger('grace_days')->default(0);
            $table->unsignedInteger('version')->default(1);        // bump when terms change; old subs keep their snapshot
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'is_public', 'sort_order']);
        });

        Schema::create('seller_plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature_key', 60);                     // active_listings, stories_per_month, featured_placement ...
            $table->string('label');
            $table->string('value_type', 20)->default('limit');    // boolean, limit, text
            $table->boolean('bool_value')->default(false);
            $table->unsignedBigInteger('limit_value')->nullable();
            $table->boolean('is_unlimited')->default(false);
            $table->string('text_value')->nullable();
            $table->string('icon', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['seller_plan_id', 'feature_key']);
        });

    }

    public function down(): void
    { 
        Schema::dropIfExists('seller_plan_features');
        Schema::dropIfExists('seller_plans');
    }
};
