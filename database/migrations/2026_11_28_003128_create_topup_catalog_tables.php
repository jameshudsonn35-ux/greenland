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
        Schema::create('topup_provider_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_account_id')->unique()->constrained('provider_accounts')->restrictOnDelete();
            $table->string('balance_currency_code', 10);
            $table->foreign('balance_currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('balance', 24, 8)->nullable();
            $table->timestamp('balance_checked_at')->nullable();
            $table->decimal('markup_percent', 6, 2)->nullable();
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_failed_at')->nullable();
            $table->string('safe_error_code', 60)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });

        Schema::create('topup_operators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->string('slug', 80);
            $table->string('name');
            $table->displayMedia();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['country_id', 'slug']);
            $table->index(['country_id', 'is_active', 'sort_order']);
        });

        Schema::create('topup_provider_operators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('topup_operator_id')->nullable()->constrained('topup_operators')->nullOnDelete();
            $table->string('provider_country_code', 10)->default('*');
            $table->string('provider_code', 120);
            $table->string('provider_name')->nullable();
            $table->boolean('supports_airtime')->default(false);
            $table->boolean('supports_data')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('provider_data_hash', 64)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(
                ['provider_id', 'provider_country_code', 'provider_code'],
                'topup_provider_operator_code_unique'
            );
            $table->unique(
                ['provider_id', 'topup_operator_id'],
                'topup_provider_operator_mapping_unique'
            );
            $table->index(['topup_operator_id', 'is_active']);
        });

        Schema::create('topup_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topup_provider_operator_id')
                ->constrained('topup_provider_operators')
                ->restrictOnDelete();
            $table->foreignId('topup_operator_id')->nullable()->constrained('topup_operators')->nullOnDelete();
            $table->string('type', 20);
            $table->string('provider_product_code', 120);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('validity', 80)->nullable();
            $table->string('denomination_type', 20)->default('fixed');
            $table->string('receive_currency_code', 10);
            $table->foreign('receive_currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('receive_min', 24, 8);
            $table->decimal('receive_max', 24, 8);
            $table->decimal('provider_cost_fixed', 24, 8)->nullable();
            $table->decimal('provider_cost_rate', 24, 12)->nullable();
            $table->string('provider_cost_currency_code', 10);
            $table->foreign('provider_cost_currency_code')->references('code')->on('currencies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('markup_percent', 6, 2)->nullable();
            $table->string('review_status', 30)->default('draft');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_visible')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('provider_data_hash', 64)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(
                ['topup_provider_operator_id', 'type', 'provider_product_code'],
                'topup_product_provider_code_unique'
            );
            $table->index(['topup_operator_id', 'type', 'is_active', 'is_visible'], 'topup_product_operator_active_idx');
            $table->index(['review_status', 'is_active', 'is_visible'], 'topup_product_review_active_idx');
        });

        Schema::create('topup_catalog_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained('provider_accounts')->nullOnDelete();
            $table->string('sync_type', 30);
            $table->string('status', 20)->default('running');
            $table->unsignedInteger('records_seen')->default(0);
            $table->unsignedInteger('records_created')->default(0);
            $table->unsignedInteger('records_updated')->default(0);
            $table->unsignedInteger('records_failed')->default(0);
            $table->string('safe_error_code', 60)->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['provider_id', 'started_at'], 'topup_sync_provider_started_idx');
            $table->index(['status', 'started_at'], 'topup_sync_status_started_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('topup_catalog_sync_runs');
        Schema::dropIfExists('topup_products');
        Schema::dropIfExists('topup_provider_operators');
        Schema::dropIfExists('topup_operators');
        Schema::dropIfExists('topup_provider_accounts');
    }
};
