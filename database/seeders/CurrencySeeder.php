<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\CurrencySetting;
use Illuminate\Database\Seeder;

/**
 * Idempotent. Source fields are updated; admin choices (is_active, settings, media) are not overwritten.
 * Money switches (checkout/deposit/withdrawal) start OFF on purpose: enabling a currency is a deliberate decision.
 */
class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        // code, name, symbol, decimals, flag/glyph
        $list = [
            ['USD', 'US Dollar', '$', 2, '🇺🇸'], ['EUR', 'Euro', '€', 2, '🇪🇺'], ['GBP', 'British Pound', '£', 2, '🇬🇧'],
            ['NGN', 'Nigerian Naira', '₦', 2, '🇳🇬'], ['GHS', 'Ghanaian Cedi', '₵', 2, '🇬🇭'], ['KES', 'Kenyan Shilling', 'KSh', 2, '🇰🇪'],
            ['ZAR', 'South African Rand', 'R', 2, '🇿🇦'], ['UGX', 'Ugandan Shilling', 'USh', 0, '🇺🇬'], ['TZS', 'Tanzanian Shilling', 'TSh', 2, '🇹🇿'],
            ['XOF', 'West African CFA Franc', 'CFA', 0, '🌍'], ['XAF', 'Central African CFA Franc', 'FCFA', 0, '🌍'], ['EGP', 'Egyptian Pound', 'E£', 2, '🇪🇬'],
            ['MAD', 'Moroccan Dirham', 'MAD', 2, '🇲🇦'], ['CAD', 'Canadian Dollar', 'C$', 2, '🇨🇦'], ['AUD', 'Australian Dollar', 'A$', 2, '🇦🇺'],
            ['NZD', 'New Zealand Dollar', 'NZ$', 2, '🇳🇿'], ['JPY', 'Japanese Yen', '¥', 0, '🇯🇵'], ['CNY', 'Chinese Yuan', '¥', 2, '🇨🇳'],
            ['INR', 'Indian Rupee', '₹', 2, '🇮🇳'], ['PKR', 'Pakistani Rupee', '₨', 2, '🇵🇰'], ['BDT', 'Bangladeshi Taka', '৳', 2, '🇧🇩'],
            ['AED', 'UAE Dirham', 'AED', 2, '🇦🇪'], ['SAR', 'Saudi Riyal', 'SAR', 2, '🇸🇦'], ['TRY', 'Turkish Lira', '₺', 2, '🇹🇷'],
            ['BRL', 'Brazilian Real', 'R$', 2, '🇧🇷'], ['MXN', 'Mexican Peso', 'MX$', 2, '🇲🇽'], ['CHF', 'Swiss Franc', 'CHF', 2, '🇨🇭'],
            ['SEK', 'Swedish Krona', 'kr', 2, '🇸🇪'], ['NOK', 'Norwegian Krone', 'kr', 2, '🇳🇴'], ['DKK', 'Danish Krone', 'kr', 2, '🇩🇰'],
            ['PLN', 'Polish Zloty', 'zł', 2, '🇵🇱'], ['SGD', 'Singapore Dollar', 'S$', 2, '🇸🇬'], ['HKD', 'Hong Kong Dollar', 'HK$', 2, '🇭🇰'],
            ['KRW', 'South Korean Won', '₩', 0, '🇰🇷'], ['PHP', 'Philippine Peso', '₱', 2, '🇵🇭'], ['IDR', 'Indonesian Rupiah', 'Rp', 2, '🇮🇩'],
            ['MYR', 'Malaysian Ringgit', 'RM', 2, '🇲🇾'], ['THB', 'Thai Baht', '฿', 2, '🇹🇭'], ['VND', 'Vietnamese Dong', '₫', 0, '🇻🇳'],
        ];

        foreach ($list as $i => [$code, $name, $symbol, $decimals, $glyph]) {
            $currency = Currency::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'symbol' => $symbol, 'decimal_places' => $decimals, 'is_fiat' => true]
            );

            if ($currency->wasRecentlyCreated) {
                $currency->update(['is_active' => true, 'sort_order' => $i, 'media_type' => 'glyph', 'glyph' => $glyph, 'image_alt' => $name]);
            }

            CurrencySetting::firstOrCreate(['currency_code' => $code], [
                'enabled_for_display' => true,
                'display_precision' => $decimals,
                'transaction_precision' => $decimals,
            ]);
        }

        $this->command?->info('Currencies seeded: ' . Currency::count());
    }
}