<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Support\P2p\P2pStateMap;
use Database\Seeders\Demo\MarketplaceUserSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class P2pDemoSeeder extends Seeder
{
    /** @var list<array{reference: string, price: string, min: string, max: string, quantity: string}> */
    private const OFFERS = [
        ['reference' => 'P2P-DEMO-001', 'price' => '1512', 'min' => '20000', 'max' => '400000', 'quantity' => '5000'],
        ['reference' => 'P2P-DEMO-002', 'price' => '1515', 'min' => '10000', 'max' => '250000', 'quantity' => '3000'],
        ['reference' => 'P2P-DEMO-003', 'price' => '1509', 'min' => '50000', 'max' => '600000', 'quantity' => '8000'],
        ['reference' => 'P2P-DEMO-004', 'price' => '1518', 'min' => '5000', 'max' => '150000', 'quantity' => '2000'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo P2P traders are only seeded locally.');

            return;
        }

        if (DB::table('currencies')->whereIn('code', ['USD', 'NGN'])->count() !== 2) {
            $this->command?->error('USD and NGN are required. Run CurrencySeeder first.');

            return;
        }

        $asset = DB::table('p2p_assets')->where('symbol', 'USDT')->value('id');
        $network = DB::table('p2p_networks')->where('code', 'TRC20')->value('id');
        $pair = $asset && $network
            ? DB::table('p2p_asset_networks')
                ->where('p2p_asset_id', $asset)
                ->where('p2p_network_id', $network)
                ->value('id')
            : null;

        if (! $pair) {
            $this->command?->error('USDT/TRC20 is missing. Run P2pCryptoSeeder first.');

            return;
        }

        $this->call(MarketplaceUserSeeder::class);
        $seller = User::query()
            ->where('email', MarketplaceUserSeeder::ACCOUNT_EMAIL)
            ->first();

        if ($seller === null) {
            $this->command?->error('The marketplace demo account could not be created.');

            return;
        }

        DB::table('p2p_assets')->where('id', $asset)->update(['is_active' => true]);
        DB::table('p2p_networks')->where('id', $network)->update(['is_active' => true]);
        DB::table('p2p_asset_networks')->where('id', $pair)->update(['is_active' => true]);

        $created = DB::transaction(function () use ($seller, $asset, $network, $pair): int {
            $now = now();
            $merchant = DB::table('p2p_merchants')->where('user_id', $seller->getKey())->first();
            $merchantValues = [
                'status' => P2pStateMap::MERCHANT_APPROVED,
                'display_name' => 'Kelechi O. (demo)',
                'terms_accepted_at' => $merchant->terms_accepted_at ?? $now,
                'completed_count' => 1406,
                'cancelled_count' => 20,
                'positive_count' => 1385,
                'negative_count' => 21,
                'release_seconds_total' => 393000,
                'release_samples' => 1406,
                'updated_at' => $now,
            ];

            if ($merchant === null) {
                DB::table('p2p_merchants')->insert($merchantValues + [
                    'user_id' => $seller->getKey(),
                    'created_at' => $now,
                ]);
            }

            $created = 0;

            foreach (self::OFFERS as $offer) {
                $existing = DB::table('p2p_ads')->where('reference', $offer['reference'])->first();

                if ($existing !== null) {
                    if ((int) $existing->user_id !== (int) $seller->getKey()) {
                        throw new RuntimeException("Demo P2P ad reference [{$offer['reference']}] belongs to another user.");
                    }

                    continue;
                }

                DB::table('p2p_ads')->insert([
                    'reference' => $offer['reference'],
                    'user_id' => $seller->getKey(),
                    'side' => P2pStateMap::SIDE_SELL,
                    'p2p_asset_id' => $asset,
                    'p2p_network_id' => $network,
                    'p2p_asset_network_id' => $pair,
                    'fiat_currency' => 'NGN',
                    'price_type' => P2pStateMap::PRICE_FIXED,
                    'price' => $offer['price'],
                    'total_qty' => $offer['quantity'],
                    'min_fiat_amount' => $offer['min'],
                    'max_fiat_amount' => $offer['max'],
                    'fulfil_minutes' => 30,
                    'terms' => 'Demo ad. Cannot be traded.',
                    'status' => P2pStateMap::AD_ACTIVE,
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $created++;
            }

            return $created;
        });

        $this->command?->info('Demo P2P offers ready for '.$seller->name.': '.count(self::OFFERS)." offers, {$created} created.");
    }
}
