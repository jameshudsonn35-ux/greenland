<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_disputes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 40);
            $table->text('description');
            $table->string('state', 30)->default('open');           // open, awaiting_seller, under_review, resolved, closed
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_code', 40)->nullable();
            $table->timestamps();

            $table->index(['state', 'response_due_at']);
            $table->index('order_id');
        });

        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_dispute_id')->constrained()->cascadeOnDelete();
            $table->string('sender_type', 20);                      // buyer, seller, admin
            $table->unsignedBigInteger('sender_id');
            $table->text('body');
            $table->boolean('is_internal')->default(false);         // admin-only note
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_dispute_id', 'created_at']);
        });

        Schema::create('dispute_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path');                                  // PRIVATE disk only; serve via short-lived signed URLs
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('dispute_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('admins')->restrictOnDelete();
            $table->foreignId('second_approver_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('decision', 30);                         // full_refund, partial_refund, release, dismissed
            $table->decimal('refund_amount', 24, 8)->nullable();
            $table->decimal('release_amount', 24, 8)->nullable();
            $table->text('reason');                                  // required for every decision
            $table->text('evidence_summary')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_decisions');
        Schema::dropIfExists('dispute_evidence');
        Schema::dropIfExists('dispute_messages');
        Schema::dropIfExists('order_disputes');
    }
};
