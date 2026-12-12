<?php

use App\Support\Registration\EmailPolicy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_canonical')->nullable();           // alias-proof form of the email
            $table->string('registration_ip', 45)->nullable();       // for fraud investigations
            $table->string('registration_ip_hash', 64)->nullable();
            $table->string('registration_subnet_hash', 64)->nullable();
            $table->string('registration_user_agent', 255)->nullable();
            $table->string('registration_country', 2)->nullable();   // network-detected hint, never trusted
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('terms_version', 30)->nullable();
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->string('privacy_version', 30)->nullable();
            $table->timestamp('marketing_consent_at')->nullable();
        });

        // Backfill existing users. If two existing emails collapse to the same canonical form,
        // only the first keeps it (the unique index below must not fail on old data).
        $seen = [];
        DB::table('users')->orderBy('id')->select(['id', 'email'])->chunkById(500, function ($rows) use (&$seen) {
            foreach ($rows as $row) {
                $canonical = EmailPolicy::canonical((string) $row->email);
                if (isset($seen[$canonical])) {
                    continue;
                }
                $seen[$canonical] = true;
                DB::table('users')->where('id', $row->id)->update(['email_canonical' => $canonical]);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email_canonical');
            $table->index('registration_ip_hash');
            $table->index('registration_subnet_hash');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_canonical']);
            $table->dropIndex(['registration_ip_hash']);
            $table->dropIndex(['registration_subnet_hash']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_canonical',
                'registration_ip',
                'registration_ip_hash',
                'registration_subnet_hash',
                'registration_user_agent',
                'registration_country',
                'terms_accepted_at',
                'terms_version',
                'privacy_accepted_at',
                'privacy_version',
                'marketing_consent_at',
            ]);
        });
    }
};