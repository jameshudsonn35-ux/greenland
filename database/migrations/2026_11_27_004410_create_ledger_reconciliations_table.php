<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('batch_reference', 120)->nullable();
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->decimal('external_total', 24, 8);
            $table->decimal('internal_total', 24, 8);
            $table->decimal('variance', 24, 8)->default(0);
            $table->string('state', 20)->default('open');            // open, matched, variance, resolved
            $table->json('exceptions')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['state', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_reconciliations');
    }
};