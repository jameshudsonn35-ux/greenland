<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('avatar')->nullable();
            $table->string('country_code', 2)->nullable()->index();
            $table->string('locale', 10)->default('en');
            $table->string('display_currency', 10)->default('USD'); // display only, never moves money
            $table->string('theme', 10)->default('system');         // light | dark | system
            $table->string('status', 20)->default('active')->index(); // active, suspended, banned
            $table->boolean('is_seller')->default(false);
            $table->unsignedTinyInteger('kyc_level')->default(0);
            $table->string('transaction_pin')->nullable();
            $table->timestamp('pin_set_at')->nullable();
            $table->unsignedTinyInteger('pin_failed_attempts')->default(0);
            $table->timestamp('pin_locked_until')->nullable();

            // Referrals
            $table->string('referral_code', 20)->nullable()->unique();
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();

            // Security
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username',
                'phone',
                'phone_verified_at',
                'avatar',
                'country_code',
                'locale',
                'display_currency',
                'theme',
                'status',
                'is_seller',
                'kyc_level',
                'transaction_pin',
                'pin_set_at',
                'pin_failed_attempts',
                'pin_locked_until',
                'referral_code',
                'referred_by',
                'last_login_at',
                'last_login_ip',
                'failed_login_attempts',
                'locked_until',
            ]);
        });
    }
};
