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
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins')->nullOnDelete();

            $table->string('subject');
            $table->string('category', 30)->default('other');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('open');

            // Link a ticket to what it is about (a Deposit, Withdrawal, Order...)
            $table->nullableMorphs('related');

            $table->timestamp('last_reply_at')->nullable();
            $table->string('last_reply_by', 10)->nullable();      // user / staff
            $table->timestamp('first_response_at')->nullable();   // support SLA metric
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();

            $table->unsignedTinyInteger('rating')->nullable();    // 1-5 satisfaction
            $table->text('rating_comment')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'priority', 'last_reply_at']);
            $table->index(['assigned_admin_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
