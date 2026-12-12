<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_order_id')->constrained('proxy_orders')->restrictOnDelete();
            $table->string('label', 80)->nullable();
            $table->string('protocol', 10);                 // ProxyProtocol
            $table->string('host', 255);                    // provider gateway or IP host (not a secret)
            $table->unsignedSmallInteger('port');
            $table->string('ip_address_masked', 64)->nullable();
            $table->text('credentials');                    // encrypted array (username, password, ...): never plain text
            $table->string('status', 20)->default('active'); // ProxyCredentialStatus
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('first_revealed_at')->nullable();
            $table->timestamp('last_revealed_at')->nullable();
            $table->unsignedInteger('reveal_count')->default(0);
            $table->timestamp('rotated_at')->nullable();
            $table->timestamps();

            $table->index(['proxy_order_id', 'status'], 'pc_order_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_credentials');
    }
};