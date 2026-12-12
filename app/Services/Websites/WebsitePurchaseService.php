<?php

namespace App\Services\Websites;

use App\Enums\ServiceType;
use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Enums\WebsiteServicePackageLicenseType;
use App\Enums\WebsiteServicePackageStatus;
use App\Models\Category;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectEvent;
use App\Models\WebsiteServicePackage;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\Marketplace\MoneyFormatter;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class WebsitePurchaseService
{
    public function __construct(private readonly OrderPaymentHandler $payments) {}

    public function purchase(User $buyer, string $packageSlug, string $idempotencyKey, ?string $ipAddress = null): WebsiteProject
    {
        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw CheckoutException::invalid();
        }

        $existing = WebsiteProject::query()
            ->where('user_id', $buyer->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            return $this->existingProject($existing, $packageSlug);
        }

        if (! setting_bool('payments.checkout_enabled', false) || ! $this->payments->isAvailable()) {
            throw CheckoutException::closed();
        }

        if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
            throw CheckoutException::verifyEmail();
        }

        $this->throttle($buyer, $ipAddress);

        return DB::transaction(function () use ($buyer, $packageSlug, $idempotencyKey, $ipAddress): WebsiteProject {
            User::query()->lockForUpdate()->findOrFail($buyer->getKey());

            $existing = WebsiteProject::query()
                ->where('user_id', $buyer->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $this->existingProject($existing, $packageSlug);
            }

            $package = WebsiteServicePackage::query()
                ->where('slug', $packageSlug)
                ->lockForUpdate()
                ->first();

            if ($package === null || $package->status !== WebsiteServicePackageStatus::Published) {
                throw CheckoutException::unavailable();
            }

            $category = Category::query()->lockForUpdate()->find($package->category_id);

            if ($category === null
                || ! $category->is_active
                || $category->service_type !== ServiceType::WebsiteTemplate->value) {
                throw CheckoutException::unavailable();
            }

            if ($package->license_type === WebsiteServicePackageLicenseType::Exclusive
                && WebsiteProject::query()
                    ->where('website_service_package_id', $package->getKey())
                    ->where('kind', WebsiteProjectKind::ReadyMade->value)
                    ->exists()) {
                throw CheckoutException::unavailable();
            }

            if ((int) $package->price_minor <= 0) {
                throw CheckoutException::unavailable();
            }

            $currency = strtoupper((string) $package->currency_code);
            $currencySetting = CurrencySetting::query()
                ->where('currency_code', $currency)
                ->whereHas('currency', fn ($query) => $query->where('is_active', true))
                ->lockForUpdate()
                ->first();

            if ($currencySetting === null
                || ! $currencySetting->enabled_for_checkout
                || ! $currencySetting->enabled_for_refunds
                || $currencySetting->in_maintenance) {
                throw CheckoutException::currencyUnavailable();
            }

            $price = $this->priceDecimal((int) $package->price_minor, $currency);
            if (strlen(explode('.', $price, 2)[0]) > 16) {
                throw CheckoutException::unavailable();
            }

            $order = $this->createOrder($buyer, $package, $price, $idempotencyKey, $ipAddress);
            $item = $this->createOrderItem($order, $package, $price);
            $this->payments->collect($order, $buyer);

            $now = now();
            $snapshot = $this->packageSnapshot($package, $price);
            $project = WebsiteProject::query()->create([
                'reference' => $this->projectReference(),
                'kind' => WebsiteProjectKind::ReadyMade,
                'user_id' => $buyer->getKey(),
                'category_id' => $category->getKey(),
                'website_service_package_id' => $package->getKey(),
                'order_item_id' => $item->getKey(),
                'name' => $package->name,
                'website_type' => $package->website_type,
                'currency_code' => $currency,
                'package_snapshot' => $snapshot,
                'status' => WebsiteProjectStatus::Paid,
                'revision_limit' => $package->revision_limit,
                'submitted_at' => $now,
                'paid_at' => $now,
                'expected_delivery_at' => $now->copy()->addDays((int) $package->delivery_days),
                'last_activity_at' => $now,
                'idempotency_key' => $idempotencyKey,
            ]);

            WebsiteProjectEvent::query()->create([
                'website_project_id' => $project->getKey(),
                'actor_user_id' => $buyer->getKey(),
                'actor_type' => WebsiteProjectEventActorType::Customer,
                'type' => 'ready_made_purchased',
                'message' => __('Ready-made website purchased. Payment is held safely for this project.'),
                'is_customer_visible' => true,
                'metadata' => [
                    'order_uuid' => $order->uuid,
                    'package_slug' => $package->slug,
                ],
                'created_at' => $now,
            ]);

            $package->forceFill([
                'purchases_count' => (int) $package->purchases_count + 1,
                'status' => $package->license_type === WebsiteServicePackageLicenseType::Exclusive
                    ? WebsiteServicePackageStatus::Unavailable
                    : WebsiteServicePackageStatus::Published,
            ])->save();

            return $project->refresh();
        });
    }

    private function existingProject(WebsiteProject $project, string $packageSlug): WebsiteProject
    {
        if (($project->package_snapshot['slug'] ?? null) !== $packageSlug) {
            throw CheckoutException::invalid();
        }

        return $project;
    }

    private function createOrder(User $buyer, WebsiteServicePackage $package, string $price, string $idempotencyKey, ?string $ipAddress): Order
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';
        $order = new Order;
        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $this->orderNumber($prefix),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => null,
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => strtoupper((string) $package->currency_code),
            'subtotal' => $price,
            'discount_amount' => '0',
            'fee_total' => '0',
            'tax_total' => '0',
            'total' => $price,
            'seller_gross' => $price,
            'seller_fee' => '0',
            'seller_net' => $price,
            'idempotency_key' => 'website:'.$buyer->getKey().':'.$idempotencyKey,
            'ip_address' => $ipAddress,
            'metadata' => [
                'source' => 'website',
                'website_service_package_id' => $package->getKey(),
                'website_service_package_slug' => $package->slug,
            ],
        ])->save();

        return $order;
    }

    private function createOrderItem(Order $order, WebsiteServicePackage $package, string $price): OrderItem
    {
        return OrderItem::query()->create([
            'order_id' => $order->getKey(),
            'product_id' => null,
            'title_snapshot' => $package->name,
            'image_snapshot' => $package->image,
            'quantity' => 1,
            'unit_price' => $price,
            'line_total' => $price,
            'currency_code' => strtoupper((string) $package->currency_code),
            'fulfillment_mode' => 'website',
            'status' => OrderStateMap::ITEM_PENDING,
            'options' => [
                'package_slug' => $package->slug,
                'license_type' => $package->license_type->value,
                'package_version' => (int) $package->version,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function packageSnapshot(WebsiteServicePackage $package, string $price): array
    {
        return [
            'id' => $package->getKey(),
            'code' => $package->code,
            'name' => $package->name,
            'slug' => $package->slug,
            'version' => (int) $package->version,
            'price_minor' => (int) $package->price_minor,
            'price_decimal' => $price,
            'currency_code' => strtoupper((string) $package->currency_code),
            'website_type' => $package->website_type,
            'technology_stack' => $package->technology_stack ?? [],
            'features' => $package->features ?? [],
            'pages' => $package->pages ?? [],
            'deliverables' => $package->deliverables ?? [],
            'requirements' => $package->requirements ?? [],
            'license_type' => $package->license_type->value,
            'license_notes' => $package->license_notes,
            'delivery_days' => (int) $package->delivery_days,
            'revision_limit' => (int) $package->revision_limit,
        ];
    }

    private function priceDecimal(int $minor, string $currency): string
    {
        $decimals = MoneyFormatter::currency($currency)->decimals;

        return (string) BigDecimal::of((string) $minor)
            ->withPointMovedLeft($decimals)
            ->toScale(8, RoundingMode::Unnecessary);
    }

    private function orderNumber(string $prefix): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('Unable to allocate a unique website order number.');
    }

    private function projectReference(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'WEB'.Str::upper(Str::random(13));

            if (! WebsiteProject::query()->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        throw new RuntimeException('Unable to allocate a unique website project reference.');
    }

    private function throttle(User $buyer, ?string $ipAddress): void
    {
        $max = max(1, (int) setting('orders.purchase_limit_per_minute', 6));

        foreach ([
            'website-purchase:user:'.$buyer->getKey(),
            'website-purchase:ip:'.($ipAddress ?? 'unknown'),
        ] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw CheckoutException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }
}
