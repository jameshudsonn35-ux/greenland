<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_id')->nullable()->unique(); // id in the source dataset
            $table->char('iso2', 2)->unique();
            $table->char('iso3', 3)->nullable()->unique();
            $table->string('numeric_code', 4)->nullable();
            $table->string('name');
            $table->string('native_name')->nullable();
            $table->string('official_name')->nullable();
            $table->string('nationality')->nullable();
            $table->string('capital')->nullable();
            $table->string('phone_code', 30)->nullable();
            $table->string('currency_code', 10)->nullable();   // plain string: NOT a FK, many are not enabled platform currencies
            $table->string('currency_name')->nullable();
            $table->string('currency_symbol', 20)->nullable();
            $table->string('tld', 20)->nullable();
            $table->string('region', 60)->nullable();
            $table->string('subregion', 80)->nullable();
            $table->json('languages')->nullable();
            $table->json('timezones')->nullable();
            $table->json('translations')->nullable();
            $table->json('borders')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('independent')->nullable();
            $table->boolean('un_member')->nullable();
            $table->unsignedBigInteger('population')->nullable();
            $table->decimal('area_km2', 14, 2)->nullable();

            $table->displayMedia();   // flag image (image) and emoji flag (glyph)

            // ---- Platform controls (set by admins, never overwritten by the seeder) ----
            $table->boolean('is_active')->default(true);
            $table->boolean('allow_registration')->default(false);
            $table->boolean('allow_selling')->default(false);
            $table->boolean('allow_checkout')->default(false);
            $table->boolean('allow_deposits')->default(false);
            $table->boolean('allow_withdrawals')->default(false);
            $table->string('risk_level', 20)->default('standard'); // low, standard, high, blocked
            $table->string('launch_status', 20)->default('planned'); // planned, pilot, live, paused
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index('region');
        });

        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_id')->unique();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->char('country_code', 2);
            $table->string('name');
            $table->string('state_code', 20)->nullable();
            $table->string('type', 60)->nullable();            // state, province, region ...
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['country_id', 'name']);
            $table->index('country_code');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_id')->unique();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->char('country_code', 2);
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['country_id', 'state_id', 'name']);
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};