<?php

namespace App\Services\Websites;

use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Enums\WebsiteQuotationStatus;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectEvent;
use App\Models\WebsiteQuotation;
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

class WebsiteQuotationPaymentService
{
    public function __construct(private readonly OrderPaymentHandler $payments) {}

    public function pay(User $buyer, string $projectReference): WebsiteProject
    {
        if (! setting_bool('payments.checkout_enabled', false) || ! $this->payments->isAvailable()) {
            throw CheckoutException::closed();
        }

        if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
            throw CheckoutException::verifyEmail();
        }

        $key = 'website-quote-payment:user:'.$buyer->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw CheckoutException::tooMany(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 60);

        return DB::transaction(function () use ($buyer, $projectReference): WebsiteProject {
            User::query()->lockForUpdate()->findOrFail($buyer->getKey());
            $project = WebsiteProject::query()
                ->where('reference', $projectReference)
                ->where('user_id', $buyer->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($project->kind !== WebsiteProjectKind::Custom) {
                throw CheckoutException::invalid();
            }

            if ($project->status === WebsiteProjectStatus::Paid && $project->order_item_id !== null) {
                return $project;
            }

            if ($project->status !== WebsiteProjectStatus::QuoteSent || $project->order_item_id !== null) {
                throw CheckoutException::notPayable();
            }

            $quotation = WebsiteQuotation::query()
                ->where('website_project_id', $project->getKey())
                ->whereIn('status', [WebsiteQuotationStatus::Sent->value, WebsiteQuotationStatus::Viewed->value])
                ->latest('version')
                ->lockForUpdate()
                ->first();

            if ($quotation === null || ($quotation->expires_at !== null && $quotation->expires_at->isPast())) {
                throw CheckoutException::notPayable();
            }

            $currency = strtoupper($quotation->currency_code);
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

            $price = $this->priceDecimal((int) $quotation->total_minor, $currency);
            if (strlen(explode('.', $price, 2)[0]) > 16) {
                throw CheckoutException::unavailable();
            }

            $order = $this->createOrder($buyer, $project, $quotation, $price);
            $item = OrderItem::query()->create([
                'order_id' => $order->getKey(),
                'product_id' => null,
                'title_snapshot' => $project->name,
                'image_snapshot' => null,
                'quantity' => 1,
                'unit_price' => $price,
                'line_total' => $price,
                'currency_code' => $currency,
                'fulfillment_mode' => 'website',
                'status' => OrderStateMap::ITEM_PENDING,
                'options' => [
                    'website_project_reference' => $project->reference,
                    'quotation_reference' => $quotation->reference,
                    'quotation_version' => (int) $quotation->version,
                ],
            ]);

            $this->payments->collect($order, $buyer);

            $now = now();
            $quotation->forceFill([
                'status' => WebsiteQuotationStatus::Accepted,
                'accepted_at' => $now,
            ])->save();
            WebsiteQuotation::query()
                ->where('website_project_id', $project->getKey())
                ->where('id', '!=', $quotation->getKey())
                ->whereIn('status', [WebsiteQuotationStatus::Sent->value, WebsiteQuotationStatus::Viewed->value])
                ->update(['status' => WebsiteQuotationStatus::Superseded->value, 'updated_at' => $now]);

            $project->forceFill([
                'order_item_id' => $item->getKey(),
                'accepted_quotation_id' => $quotation->getKey(),
                'currency_code' => $currency,
                'status' => WebsiteProjectStatus::Paid,
                'paid_at' => $now,
                'expected_delivery_at' => $now->copy()->addDays((int) $quotation->delivery_days),
                'revision_limit' => (int) $quotation->revision_limit,
                'last_activity_at' => $now,
            ])->save();

            WebsiteProjectEvent::query()->create([
                'website_project_id' => $project->getKey(),
                'actor_user_id' => $buyer->getKey(),
                'actor_type' => WebsiteProjectEventActorType::Customer,
                'type' => 'custom_website_quote_paid',
                'message' => __('Quotation accepted and paid from your Greenland wallet.'),
                'is_customer_visible' => true,
                'metadata' => [
                    'order_uuid' => $order->uuid,
                    'quotation_reference' => $quotation->reference,
                ],
                'created_at' => $now,
            ]);

            return $project->refresh();
        });
    }

    private function createOrder(User $buyer, WebsiteProject $project, WebsiteQuotation $quotation, string $price): Order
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
            'currency_code' => strtoupper($quotation->currency_code),
            'subtotal' => $price,
            'discount_amount' => '0',
            'fee_total' => '0',
            'tax_total' => '0',
            'total' => $price,
            'seller_gross' => $price,
            'seller_fee' => '0',
            'seller_net' => $price,
            'idempotency_key' => 'website-quotation:'.$quotation->getKey(),
            'metadata' => [
                'source' => 'website_custom_quotation',
                'website_project_reference' => $project->reference,
                'website_quotation_reference' => $quotation->reference,
            ],
        ])->save();

        return $order;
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

        throw new RuntimeException('Unable to allocate a unique website quotation order number.');
    }
}
