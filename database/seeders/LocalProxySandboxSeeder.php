<?php

namespace Database\Seeders;

use App\Enums\ProxyOfferReviewStatus;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyRotationMode;
use App\Enums\ProxyType;
use App\Enums\SettingType;
use App\Models\Provider;
use App\Models\ProxyProduct;
use App\Models\Setting;
use App\Services\Providers\Proxies\ProxyApiConfig;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalProxySandboxSeeder extends Seeder
{
    private const PROVIDER_SLUG = 'local-proxy-sandbox';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('The local proxy sandbox seeder may only run when APP_ENV=local.');
        }

        app(ProxyApiConfig::class)->usable('local_sandbox');

        $provider = Provider::withTrashed()->firstOrNew(['slug' => self::PROVIDER_SLUG]);

        if ($provider->trashed()) {
            $provider->restore();
        }
        $provider->forceFill([
            'name' => 'Local proxy simulation',
            'adapter_class' => config('proxies.apis.local_sandbox.adapter'),
            'health_status' => 'healthy',
            'is_enabled' => true,
            'in_maintenance' => false,
            'commercial_approved_at' => now(),
            'notes' => 'Local-only simulated provider. No upstream proxy service, resale permission, or network access is involved.',
        ])->save();

        $provider->accounts()->updateOrCreate(
            ['environment' => 'sandbox'],
            [
                'label' => 'Local simulation account',
                'credential_refs' => ['adapter' => 'local_only'],
                'status' => 'valid',
            ],
        );

        $provider->capabilities()->updateOrCreate(
            ['capability' => 'proxy', 'country_code' => '*'],
            [
                'is_enabled' => true,
                'is_default' => false,
                'default_slot' => null,
                'priority' => 1000,
            ],
        );

        $product = ProxyProduct::query()->firstOrNew([
            'provider_id' => $provider->getKey(),
            'provider_api' => 'local_sandbox',
            'provider_sku' => 'local-simulated-residential-1gb',
        ]);
        $product->forceFill([
            'name' => 'Local test: Simulated Residential Proxy',
            'description' => 'A local-only demo offer for testing browsing, checkout, queued provisioning, and order details. It does not provide a working proxy connection.',
            'acceptable_use' => 'Simulation only. The endpoint is reserved under .invalid and cannot route traffic.',
            'proxy_type' => ProxyType::Residential,
            'pricing_model' => ProxyPricingModel::PerGb,
            'rotation_mode' => ProxyRotationMode::Rotating,
            'protocols' => ['http'],
            'auth_methods' => ['username_password'],
            'min_quantity' => '1.000',
            'max_quantity' => '20.000',
            'quantity_step' => '1.000',
            'bytes_per_gb' => 1000000000,
            'provider_cost' => '0.010000',
            'provider_currency' => 'USD',
            'sell_price' => '0.050000',
            'sell_currency' => 'USD',
            'stock_count' => 100,
            'requires_kyc' => false,
            'priority' => 1000,
            'sort_order' => 1000,
            'resale_confirmed_at' => now(),
            'resale_reference' => 'local-simulation-not-commercial-resale',
            'is_active' => true,
            'is_visible' => true,
        ])->save();

        if ($product->review_status === ProxyOfferReviewStatus::Draft) {
            $product->review_status = ProxyOfferReviewStatus::PendingReview;
            $product->save();
        }

        if (in_array($product->review_status, [
            ProxyOfferReviewStatus::PendingReview,
            ProxyOfferReviewStatus::Suspended,
        ], true)) {
            $product->review_status = ProxyOfferReviewStatus::Approved;
            $product->save();
        } elseif ($product->review_status === ProxyOfferReviewStatus::Rejected) {
            $product->review_status = ProxyOfferReviewStatus::Draft;
            $product->save();
            $product->review_status = ProxyOfferReviewStatus::PendingReview;
            $product->save();
            $product->review_status = ProxyOfferReviewStatus::Approved;
            $product->save();
        }

        $setting = Setting::query()->firstOrNew(['key' => 'services.proxies.enabled']);

        if (! $setting->exists) {
            $setting->forceFill([
                'type' => SettingType::Boolean,
                'group' => 'services',
                'label' => 'Proxy services enabled',
                'default_value' => '0',
                'is_public' => false,
                'is_sensitive' => false,
                'is_locked' => false,
            ]);
        }

        $setting->value = '1';
        $setting->save();

        $this->command?->info('Local proxy simulation seeded. No real provider requests or proxy access are enabled.');
    }
}
