<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_restrictions', function (Blueprint $table) {
            $table->id();
            // At least one of type/country must be set (enforced in the model). Both set = that type in that country.
            $table->string('proxy_type', 20)->nullable();    // ProxyType
            $table->foreignId('country_id')->nullable()->constrained('countries')->cascadeOnDelete();
            $table->string('restriction_type', 30);          // ProxyRestrictionType
            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'restriction_type'], 'pr_active_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_restrictions');
    }
};