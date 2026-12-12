<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoNotificationSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demo notifications are never seeded in production.');

            return;
        }

        $user = User::query()->orderBy('id')->first();

        if (! $user) {
            $this->command?->warn('No users found. Register an account first.');

            return;
        }

        $types = fn (string $category) => (array) config('greenland.notifications.types.'.$category, []);

        // [type, title, body, url, minutes ago, read]
        $samples = [
            [$types('orders')[1] ?? '', 'Order delivered (sample)', 'Your order #GL-10482 has been delivered. Open it to view your product.', '/marketplace', 5, false],
            [$types('messages')[0] ?? '', 'New message from Vino (sample)', 'Your account details are ready. Check the order chat.', '/marketplace', 18, false],
            [$types('wallet')[0] ?? '', 'Deposit confirmed (sample)', '$500.00 has been added to your wallet.', '/wallet', 95, false],
            [$types('security')[0] ?? '', 'Sign-in temporarily blocked (sample)', 'There were too many failed sign-in attempts on your account.', '/settings/security', 240, false],
            [$types('wallet')[2] ?? '', 'Referral reward paid (sample)', 'You earned $5.00 because a friend you invited completed their first order.', '/referrals', 600, true],
            [$types('merchant')[0] ?? '', 'Seller verification approved (sample)', 'You can now publish listings.', '/', 1500, true],
            [$types('orders')[2] ?? '', 'Dispute opened (sample)', 'A dispute was opened on order #GL-10398. Our team will review it.', '/marketplace', 2900, true],
            [$types('promo')[0] ?? '', 'New: eSIM data plans (sample)', 'Stay connected in more countries.', '/', 4300, true],
            ['App\Notifications\UnmappedExample', 'Unmapped notification type (sample)', 'Types not listed in config appear under General.', null, 5800, true],
            [$types('wallet')[1] ?? '', 'Withdrawal processed (sample)', 'Your withdrawal of $250.00 is on its way.', '/wallet', 8600, true],
            [$types('orders')[0] ?? '', 'Order placed (sample)', 'Order #GL-10455 was created and the seller was notified.', '/marketplace', 11500, true],
            [$types('security')[1] ?? '', 'New sign-in detected (sample)', 'A new device signed in to your account.', 'https://example.invalid/this-link-is-not-shown', 14400, true],
        ];

        foreach ($samples as $index => [$type, $title, $body, $url, $minutesAgo, $read]) {
            $created = now()->subMinutes($minutesAgo);

            $user->notifications()->updateOrCreate(
                ['id' => $this->uuid($user->getKey(), $index)],
                [
                    'type' => $type,
                    'data' => array_filter(['title' => $title, 'body' => $body, 'url' => $url], fn ($v) => $v !== null),
                    'read_at' => $read ? $created->copy()->addMinutes(3) : null,
                    'created_at' => $created,
                    'updated_at' => $created,
                ],
            );
        }

        $this->command?->info('Seeded '.count($samples).' sample notifications for '.$user->email.'.');
    }

    /** Deterministic UUID so re-running updates rows instead of duplicating them. */
    private function uuid(int|string $userId, int $index): string
    {
        $hash = md5("greenland-demo-notification-{$userId}-{$index}");

        return sprintf('%s-%s-4%s-8%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 13, 3), substr($hash, 17, 3), substr($hash, 20, 12));
    }
}