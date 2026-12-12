<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_accounts', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('owner');                  // user; NULL for platform/system accounts
            $table->string('code', 80)->nullable()->unique(); // system accounts: e.g. platform_fees:USD
            $table->string('type', 40);
            $table->string('currency_code', 10);
            $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnUpdate();
            $table->string('status', 20)->default('active');  // active, frozen, closed
            $table->boolean('allow_negative')->default(false);

            // CACHE ONLY. The ledger entries are the source of truth. Update inside the same
            // DB transaction as the entries, using lockForUpdate(), and verify in reconciliation.
            $table->decimal('ledger_balance', 24, 8)->default(0);
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id', 'type', 'currency_code'], 'wallet_account_owner_unique');
            $table->index(['type', 'currency_code']);
        }); 
    }

    public function down(): void
    { 
        Schema::dropIfExists('wallet_accounts');
    }
};