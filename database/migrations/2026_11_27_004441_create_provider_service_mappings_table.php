<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Links a Greenland catalog item to a provider's service ID. Never assume IDs/statuses match across providers.
        Schema::create('provider_service_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('gift_id')->nullable()->constrained('gifts')->nullOnDelete();
            $table->string('provider_product_code', 120);
            $table->string('provider_service_name')->nullable();
            $table->string('capability', 40);                        // social_engagement, temporary_number, proxy, esim, topup, gift, domain
            $table->string('platform', 60)->nullable();
            $table->string('service_type', 60)->nullable();          // followers, likes, otp, residential ...
            $table->string('country_code', 3)->default('*');
            $table->unsignedInteger('min_quantity')->nullable();
            $table->unsignedInteger('max_quantity')->nullable();
            $table->decimal('provider_cost', 24, 8);
            $table->unsignedInteger('cost_per_units')->default(1);   // e.g. 1000
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->boolean('refill_supported')->default(false);
            $table->boolean('cancel_supported')->default(false);
            $table->json('status_map')->nullable();                  // provider status => Greenland state
            $table->string('policy_status', 20)->default('pending_review'); // pending_review, approved, rejected
            $table->string('test_status', 20)->default('untested');  // untested, passed, failed
            $table->boolean('is_active')->default(false);            // never auto-published
            $table->timestamp('last_synced_at')->nullable();
            $table->displayMedia();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_product_code', 'country_code'], 'mapping_unique');
            $table->index(['capability', 'is_active', 'policy_status']);
            $table->index(['gift_id', 'capability', 'is_active'], 'gift_mapping_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_service_mappings');
    }
};
