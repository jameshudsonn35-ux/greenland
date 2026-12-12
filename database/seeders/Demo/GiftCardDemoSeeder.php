<?php

namespace Database\Seeders\Demo;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Models\Currency;
use App\Models\GiftCardBrand;
use App\Models\GiftCardOffer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GiftCardDemoSeeder extends Seeder
{
    /** @var list<array{public_id: string, brand_code: string, card_type: string, card_region: string, rate: string, total_amount: string, min_amount: string, max_amount: string, views_count: int, completed_orders_count: int}> */
    private const OFFERS = [
        ['public_id' => '01M8VNGDRRJSMJ6YT6TN8X792Q', 'brand_code' => 'APPLE', 'card_type' => 'ecode', 'card_region' => 'United States', 'rate' => '0.88000000', 'total_amount' => '500.00', 'min_amount' => '25.00', 'max_amount' => '250.00', 'views_count' => 412, 'completed_orders_count' => 86],
        ['public_id' => '01M8VNGDRRJSMJ6YT6TN8X792R', 'brand_code' => 'STEAM', 'card_type' => 'ecode', 'card_region' => 'United States', 'rate' => '0.84000000', 'total_amount' => '300.00', 'min_amount' => '10.00', 'max_amount' => '100.00', 'views_count' => 286, 'completed_orders_count' => 54],
        ['public_id' => '01M8VNGDVE0BBKCG09QMQZJ4QR', 'brand_code' => 'GOOGLE_PLAY', 'card_type' => 'digital', 'card_region' => 'United States', 'rate' => '0.82000000', 'total_amount' => '400.00', 'min_amount' => '25.00', 'max_amount' => '200.00', 'views_count' => 337, 'completed_orders_count' => 61],
        ['public_id' => '01M8VNGDVFQ7VQQ71HH8NFQE4R', 'brand_code' => 'NETFLIX', 'card_type' => 'digital', 'card_region' => 'United States', 'rate' => '0.80000000', 'total_amount' => '250.00', 'min_amount' => '15.00', 'max_amount' => '150.00', 'views_count' => 193, 'completed_orders_count' => 42],
        ['public_id' => '01M8VNGDVFQ7VQQ71HH8NFQE4S', 'brand_code' => 'NIKE', 'card_type' => 'physical', 'card_region' => 'United States', 'rate' => '0.86000000', 'total_amount' => '500.00', 'min_amount' => '25.00', 'max_amount' => '250.00', 'views_count' => 251, 'completed_orders_count' => 48],
        ['public_id' => '01M8VNGDVFQ7VQQ71HH8NFQE4T', 'brand_code' => 'RAZER', 'card_type' => 'ecode', 'card_region' => 'United States', 'rate' => '0.79000000', 'total_amount' => '300.00', 'min_amount' => '10.00', 'max_amount' => '100.00', 'views_count' => 178, 'completed_orders_count' => 36],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo gift-card offers are only seeded locally.');

            return;
        }

        if (! Currency::query()->where('code', 'USD')->where('is_active', true)->exists()) {
            $this->command?->error('An active USD currency is required. Run CurrencySeeder first.');

            return;
        }

        $brandCodes = array_values(array_unique(array_column(self::OFFERS, 'brand_code')));
        $brands = GiftCardBrand::query()
            ->whereIn('code', $brandCodes)
            ->where('is_active', true)
            ->get(['id', 'code'])
            ->keyBy('code');
        $missingBrands = array_diff($brandCodes, $brands->keys()->all());

        if ($missingBrands !== []) {
            $this->command?->error('Active gift-card brands are missing: '.implode(', ', $missingBrands).'. Run GiftCardBrandSeeder first.');

            return;
        }

        $this->call(MarketplaceUserSeeder::class);
        $seller = User::query()->where('email', MarketplaceUserSeeder::ACCOUNT_EMAIL)->first();

        if ($seller === null) {
            $this->command?->error('The marketplace demo account could not be created.');

            return;
        }

        $created = DB::transaction(function () use ($seller, $brands): int {
            $created = 0;

            foreach (self::OFFERS as $offer) {
                $existing = GiftCardOffer::withTrashed()
                    ->where('public_id', $offer['public_id'])
                    ->first();

                if ($existing !== null) {
                    if ((int) $existing->user_id !== (int) $seller->getKey()) {
                        throw new RuntimeException("Demo gift-card offer [{$offer['public_id']}] belongs to another user.");
                    }

                    continue;
                }

                GiftCardOffer::query()->create([
                    'public_id' => $offer['public_id'],
                    'user_id' => $seller->getKey(),
                    'gift_card_brand_id' => $brands->get($offer['brand_code'])->getKey(),
                    'type' => GiftCardOfferType::Sell,
                    'card_type' => $offer['card_type'],
                    'card_currency' => 'USD',
                    'card_region' => $offer['card_region'],
                    'pay_currency' => 'USD',
                    'rate' => $offer['rate'],
                    'total_amount' => $offer['total_amount'],
                    'available_amount' => $offer['total_amount'],
                    'reserved_amount' => '0',
                    'sold_amount' => '0',
                    'min_amount' => $offer['min_amount'],
                    'max_amount' => $offer['max_amount'],
                    'payment_window_minutes' => 30,
                    'terms' => 'Demo listing for marketplace preview only. Do not use for real transactions.',
                    'auto_reply' => 'This is a demo offer for local marketplace previews.',
                    'requires_verified_counterparty' => false,
                    'status' => GiftCardOfferStatus::Active,
                    'views_count' => $offer['views_count'],
                    'completed_orders_count' => $offer['completed_orders_count'],
                ]);
                $created++;
            }

            return $created;
        });

        $this->command?->info('Demo gift-card offers ready for '.$seller->name.': '.count(self::OFFERS)." offers, {$created} created.");
    }
}
