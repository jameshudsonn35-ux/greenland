<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->string('provider_api', 60);          // key in config/proxies.php: picks the adapter and the .env credentials
            $table->string('provider_sku', 120);         // provider's product id, or a stable adapter-defined code for traffic plans
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->text('acceptable_use')->nullable();

            $table->string('proxy_type', 20);            // ProxyType
            $table->string('pricing_model', 20);         // ProxyPricingModel
            $table->string('rotation_mode', 20)->default('rotating'); // ProxyRotationMode
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete(); // null = worldwide / any
            $table->string('region', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedInteger('sticky_session_minutes')->nullable();
            $table->unsignedBigInteger('traffic_quota_bytes')->nullable();
            $table->json('protocols');                   // list of ProxyProtocol values
            $table->json('auth_methods');                // list of ProxyAuthMethod values

            // Quantity is GB for per_gb products and number of IPs for per_ip_term products.
            $table->decimal('min_quantity', 12, 3)->default(1);
            $table->decimal('max_quantity', 12, 3)->nullable();
            $table->decimal('quantity_step', 12, 3)->default(1);
            $table->unsignedBigInteger('bytes_per_gb')->default(1000000000); // confirm per provider: 10^9 or 2^30
            $table->unsignedSmallInteger('term_days')->nullable();            // null = no expiry
            $table->unsignedInteger('concurrency_limit')->nullable();

            // Money: exact decimals, price per unit (per GB or per IP for the term). Currency codes are plain strings.
            $table->decimal('provider_cost', 18, 6);
            $table->string('provider_currency', 10)->default('USD');
            $table->decimal('sell_price', 18, 6);
            $table->string('sell_currency', 10)->default('USD');

            $table->unsignedInteger('stock_count')->nullable();
            $table->timestamp('stock_synced_at')->nullable();
            $table->boolean('requires_kyc')->default(true);
            $table->smallInteger('priority')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);

            // Mandatory gate from the blueprint: nothing is sellable without written resale confirmation.
            $table->string('review_status', 30)->default('draft'); // ProxyOfferReviewStatus
            $table->timestamp('resale_confirmed_at')->nullable();
            $table->string('resale_reference')->nullable();         // where the written confirmation is filed
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();

            $table->unique(['provider_id', 'provider_api', 'provider_sku'], 'pp_provider_sku_unique');
            $table->index(['proxy_type', 'country_id', 'is_active'], 'pp_type_country_active_idx');
            $table->index(['review_status', 'is_active'], 'pp_review_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_products');
    }
};