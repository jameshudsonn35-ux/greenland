<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Starter list of disposable email domains. Not exhaustive: add more below or from the admin panel. */
class RegistrationBlockSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = collect($this->disposableDomains())
            ->map(fn (string $d) => strtolower(trim($d)))->filter()->unique()
            ->map(fn (string $d) => [
                'kind' => 'email_domain', 'value' => $d, 'reason' => 'disposable email service',
                'source' => 'seed', 'expires_at' => null, 'created_at' => $now, 'updated_at' => $now,
            ])->values()->all();

        // insertOrIgnore: never touches a row an admin edited, and never creates duplicates.
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('registration_blocks')->insertOrIgnore($chunk);
        }

        $this->command?->info('Disposable domains ensured: ' . count($rows));
    }

    /** @return array<int,string> */
    protected function disposableDomains(): array
    {
        return [
            'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org', 'guerrillamailblock.com',
            'sharklasers.com', 'grr.la', '10minutemail.com', '10minutemail.net', 'tempmail.com', 'temp-mail.org',
            'temp-mail.io', 'tempmailo.com', 'tempail.com', 'yopmail.com', 'yopmail.fr', 'trashmail.com', 'trashmail.net',
            'getnada.com', 'nada.email', 'throwawaymail.com', 'maildrop.cc', 'dispostable.com', 'fakeinbox.com',
            'mohmal.com', 'emailondeck.com', 'mailnesia.com', 'mintemail.com', 'spamgourmet.com', 'mytemp.email',
            'burnermail.io', 'discard.email', 'mailcatch.com', 'moakt.com', 'tmpmail.org', 'tmpmail.net',
            'inboxkitten.com', 'anonbox.net', 'spambox.us', 'tempinbox.com', 'fakemail.net', 'emailfake.com',
            'crazymailing.com', '1secmail.com', '1secmail.net', '1secmail.org', 'tempr.email', 'dropmail.me',
            'mailpoof.com', 'owlymail.com', 'harakirimail.com', 'jetable.org',
            // ADD MORE DOMAINS HERE
        ];
    }
}