<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_services', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->displayMedia();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_restricted')->default(false);
            $table->text('restriction_note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('number_provider_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('number_service_id')->nullable()->constrained('number_services')->nullOnDelete();
            $table->string('provider_service_code', 120);
            $table->string('provider_service_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('raw_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_service_code'], 'nps_provider_code_unique');
            $table->index(['number_service_id', 'is_active']);
        });

        Schema::create('number_provider_countries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('provider_country_code', 60);
            $table->string('provider_country_name')->nullable();
            $table->boolean('supports_rental')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_country_code'], 'npc_provider_code_unique');
            $table->index(['country_id', 'is_active']);
        });

        Schema::create('number_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_service_id')->constrained('number_services')->restrictOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('number_provider_service_id')->constrained('number_provider_services')->restrictOnDelete();
            $table->foreignId('number_provider_country_id')->constrained('number_provider_countries')->restrictOnDelete();
            $table->string('operator', 60)->default('any');
            $table->string('number_type', 20)->default('activation');
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_currency', 10)->default('USD');
            $table->decimal('sell_price', 18, 6);
            $table->string('sell_currency', 10)->default('USD');
            $table->decimal('provider_max_price', 18, 6)->nullable();
            $table->unsignedInteger('stock_count')->nullable();
            $table->timestamp('stock_synced_at')->nullable();
            $table->decimal('success_rate', 5, 2)->nullable();
            $table->unsignedInteger('activation_ttl_seconds')->default(900);
            $table->boolean('allows_retry_sms')->default(false);
            $table->unsignedInteger('rental_min_hours')->nullable();
            $table->unsignedInteger('rental_max_hours')->nullable();
            $table->smallInteger('priority')->default(0);
            $table->string('review_status', 30)->default('draft');
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();

            $table->unique(
                ['provider_id', 'number_provider_service_id', 'number_provider_country_id', 'operator', 'number_type'],
                'no_provider_route_unique'
            );
            $table->index(['number_service_id', 'country_id', 'is_active'], 'no_service_country_active_idx');
            $table->index(['review_status', 'is_active'], 'no_review_active_idx');
        });

        Schema::create('number_offer_price_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_offer_id')->constrained('number_offers')->restrictOnDelete();
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_currency', 10);
            $table->unsignedInteger('stock_count')->nullable();
            $table->timestamp('captured_at');
            $table->string('raw_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['number_offer_id', 'captured_at'], 'nops_offer_captured_idx');
        });

        Schema::create('number_restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_service_id')->nullable()->constrained('number_services')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('restriction_type', 30);
            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'expires_at'], 'nr_effective_idx');
            $table->index(['number_service_id', 'country_id', 'is_active'], 'nr_scope_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_restrictions');
        Schema::dropIfExists('number_offer_price_snapshots');
        Schema::dropIfExists('number_offers');
        Schema::dropIfExists('number_provider_countries');
        Schema::dropIfExists('number_provider_services');
        Schema::dropIfExists('number_services');
    }
};
