<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reference/market rates for charts. NOT an executable price.
        Schema::create('fx_rate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fx_provider_id')->constrained('fx_providers')->restrictOnDelete();
            $table->string('base_currency', 10);
            $table->string('quote_currency', 10);
            $table->foreign('base_currency')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->foreign('quote_currency')->references('code')->on('currencies')->cascadeOnUpdate();

            // Convention: rate = units of quote_currency per 1 unit of base_currency. Never mix directions.
            $table->decimal('rate', 24, 12);
            $table->timestamp('provider_observed_at');
            $table->timestamp('fetched_at');
            $table->string('source_label', 80)->nullable();
            $table->string('response_hash', 64)->nullable();
            $table->boolean('is_stale')->default(false);
            $table->string('quality_status', 30)->default('ok');
            $table->timestamps();

            $table->unique(['fx_provider_id', 'base_currency', 'quote_currency', 'provider_observed_at'], 'fx_snapshot_unique');
            $table->index(['base_currency', 'quote_currency', 'fetched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rate_snapshots');
    }
};
