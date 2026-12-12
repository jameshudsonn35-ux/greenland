<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GeoSeeder::class,
            CurrencySeeder::class,
            GiftCardBrandSeeder::class,
            WebsiteServiceCategorySeeder::class,
            P2pCryptoSeeder::class,
            SocialMediaPlatformSeeder::class,
            SellerPlanSeeder::class,
            FxProviderSeeder::class,
            NumberServiceSeeder::class,
            SettingSeeder::class,
            PermissionSeeder::class,
            AdminSeeder::class,
            RegistrationSettingSeeder::class,
            ProviderCatalogSeeder::class,
            KycLevelSeeder::class,
            PaymentGatewaySeeder::class,
            RegistrationBlockSeeder::class,
            FaqSeeder::class,
            PageSeeder::class,
            PolicySeeder::class,
        ]);
    }
}
