<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_abuse_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('proxy_order_id')->constrained('proxy_orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // the user the report is about
            $table->string('reported_by_type', 20);          // user, admin, provider, system
            $table->unsignedBigInteger('reported_by_id')->nullable();
            $table->string('provider_complaint_ref', 120)->nullable(); // provider or third-party complaint id
            $table->string('category', 40);                  // ProxyAbuseCategory
            $table->string('status', 30)->default('open');   // ProxyAbuseReportStatus
            $table->text('notes')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category'], 'par_status_category_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_abuse_reports');
    }
};