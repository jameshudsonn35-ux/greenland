<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('boost_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained('social_media_platforms')->restrictOnDelete();
            $table->string('service_type', 40);
            $table->string('title', 120);
            $table->string('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('media_type', 20)->default('none');
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->decimal('unit_price', 24, 8);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('max_quantity')->nullable();
            $table->string('delivery_estimate')->nullable();
            $table->boolean('refill_supported')->default(false);
            $table->boolean('cancel_supported')->default(false);
            $table->unsignedSmallInteger('guarantee_days')->nullable();
            $table->text('quality_notes')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['platform_id', 'service_type', 'status'], 'boost_services_catalog_idx');
        });

        Schema::table('provider_service_mappings', function (Blueprint $table): void {
            $table->foreignId('boost_service_id')->nullable()->after('product_id')
                ->constrained('boost_services')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreignId('boost_service_id')->nullable()->after('product_id')
                ->constrained('boost_services')->nullOnDelete();
        });

        $legacyServices = DB::table('products as p')
            ->join('social_media_services as s', 's.product_id', '=', 'p.id')
            ->join('social_media_platforms as pl', 'pl.id', '=', 's.platform_id')
            ->join('provider_service_mappings as m', 'm.product_id', '=', 'p.id')
            ->where('m.capability', 'social_engagement')
            ->select([
                'p.id as legacy_product_id', 'p.title', 'p.summary', 'p.description', 'p.media_type', 'p.image', 'p.image_alt',
                'p.price', 'p.currency_code', 'p.min_quantity', 'p.max_quantity', 'p.delivery_estimate',
                'p.is_featured', 'p.status', 'p.published_at', 'p.created_at', 'p.updated_at',
                's.platform_id', 's.service_type', 's.refill_supported', 's.cancel_supported', 's.guarantee_days',
                's.quality_notes', 's.meta',
            ])
            ->distinct()
            ->orderBy('p.id')
            ->get();

        foreach ($legacyServices as $service) {
            $boostServiceId = DB::table('boost_services')->insertGetId([
                'platform_id' => $service->platform_id,
                'service_type' => $service->service_type,
                'title' => $service->title,
                'summary' => $service->summary,
                'description' => $service->description,
                'media_type' => $service->media_type,
                'image' => $service->image,
                'image_alt' => $service->image_alt,
                'unit_price' => $service->price,
                'currency_code' => $service->currency_code,
                'min_quantity' => $service->min_quantity,
                'max_quantity' => $service->max_quantity,
                'delivery_estimate' => $service->delivery_estimate,
                'refill_supported' => $service->refill_supported,
                'cancel_supported' => $service->cancel_supported,
                'guarantee_days' => $service->guarantee_days,
                'quality_notes' => $service->quality_notes,
                'meta' => $service->meta,
                'is_featured' => $service->is_featured,
                'status' => $service->status,
                'published_at' => $service->published_at,
                'created_at' => $service->created_at,
                'updated_at' => $service->updated_at,
            ]);

            DB::table('provider_service_mappings')
                ->where('product_id', $service->legacy_product_id)
                ->where('capability', 'social_engagement')
                ->update(['boost_service_id' => $boostServiceId]);

            DB::table('order_items')
                ->where('product_id', $service->legacy_product_id)
                ->where('fulfillment_mode', 'provider_api')
                ->update(['boost_service_id' => $boostServiceId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('boost_service_id');
        });

        Schema::table('provider_service_mappings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('boost_service_id');
        });

        Schema::dropIfExists('boost_services');
    }
};
