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
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kyc_level_id')->constrained('kyc_levels')->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('webhook_event_id')->nullable()->constrained('provider_webhook_events')->nullOnDelete();
            $table->string('subject_type', 20)->default('individual');
            $table->string('provider', 30)->default('toden');
            $table->string('provider_reference', 120)->nullable();
            $table->string('provider_session_id', 120)->nullable();
            $table->string('provider_customer_id', 120)->nullable();
            $table->string('workflow_id', 120)->nullable();
            $table->text('session_url')->nullable();
            $table->text('session_token')->nullable();
            $table->timestamp('session_expires_at')->nullable();
            $table->string('status', 30)->default('not_started');
            $table->string('decision', 30)->nullable();
            $table->json('decision_reasons')->nullable();
            $table->unsignedSmallInteger('risk_score')->nullable();
            $table->string('last_webhook_event', 60)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('retention_until')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('provider_payload')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_session_id'], 'kyc_provider_session_unique');
            $table->unique(['provider_id', 'provider_reference'], 'kyc_provider_reference_unique');
            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kyc_verifications');
    }
};
