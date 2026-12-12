<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_catalog_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->restrictOnDelete();
            $table->foreignId('provider_account_id')->nullable()->constrained('provider_accounts')->nullOnDelete();
            $table->string('provider_api', 60);
            $table->string('status', 20)->default('running');         // ProxySyncStatus
            $table->string('triggered_by', 20)->default('scheduler'); // scheduler, admin
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('products_seen')->default(0);
            $table->unsignedInteger('products_created')->default(0);
            $table->unsignedInteger('products_updated')->default(0);
            $table->unsignedInteger('products_deactivated')->default(0);
            $table->string('error_code', 60)->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['provider_id', 'started_at'], 'pcsr_provider_started_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_catalog_sync_runs');
    }
};