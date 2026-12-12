<?php

namespace App\Services\Business;

use App\Enums\SellerBillingCycle;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Enums\SellerSubscriptionEventType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Exceptions\BusinessPlanPaymentException;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\SellerSubscriptionEvent;
use App\Models\SellerSubscriptionInvoice;
use App\Models\User;
use App\Services\Wallet\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessPlanSubscriptionService
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function purchase(User $user, int $priceId): SellerPlanSubscription
    {
        return DB::transaction(function () use ($user, $priceId): SellerPlanSubscription {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! setting_bool('payments.wallet_enabled', false)) {
                throw BusinessPlanPaymentException::walletUnavailable();
            }

            if ($lockedUser->activeSellerSubscription() !== null) {
                throw BusinessPlanPaymentException::activeSubscriptionExists();
            }

            $now = now();
            $price = SellerPlanPrice::query()
                ->whereKey($priceId)
                ->where('is_active', true)
                ->where(fn (Builder $query): Builder => $query
                    ->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', $now))
                ->where(fn (Builder $query): Builder => $query
                    ->whereNull('effective_to')
                    ->orWhere('effective_to', '>', $now))
                ->whereHas('plan', fn (Builder $query): Builder => $query
                    ->where('is_active', true)
                    ->where('is_public', true))
                ->lockForUpdate()
                ->first();

            if ($price === null) {
                throw BusinessPlanPaymentException::priceUnavailable();
            }

            $cycle = SellerBillingCycle::tryFrom($price->billing_cycle);

            if ($cycle === null) {
                throw BusinessPlanPaymentException::priceUnavailable();
            }

            $currencySetting = CurrencySetting::query()
                ->where('currency_code', $price->currency_code)
                ->lockForUpdate()
                ->first();
            $currency = Currency::query()
                ->where('code', $price->currency_code)
                ->lockForUpdate()
                ->first();

            if ($currency === null
                || ! $currency->is_active
                || $currencySetting === null
                || ! $currencySetting->enabled_for_checkout
                || $currencySetting->in_maintenance) {
                throw BusinessPlanPaymentException::priceUnavailable();
            }

            $availableAccount = $this->ledger->userAccount(
                $lockedUser,
                WalletAccountType::UserAvailable,
                $price->currency_code,
            );

            if ($availableAccount === null) {
                throw BusinessPlanPaymentException::insufficientBalance();
            }

            if ($availableAccount->status !== 'active') {
                throw BusinessPlanPaymentException::walletUnavailable();
            }

            $periodEnd = match ($cycle) {
                SellerBillingCycle::Monthly => $now->addMonthNoOverflow(),
                SellerBillingCycle::Yearly => $now->addYearNoOverflow(),
            };
            $plan = SellerPlan::query()
                ->whereKey($price->seller_plan_id)
                ->where('is_active', true)
                ->where('is_public', true)
                ->with('features')
                ->lockForUpdate()
                ->first();

            if ($plan === null) {
                throw BusinessPlanPaymentException::priceUnavailable();
            }

            $subscription = SellerPlanSubscription::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $lockedUser->getKey(),
                'seller_plan_id' => $plan->getKey(),
                'seller_plan_price_id' => $price->getKey(),
                'status' => SellerPlanSubscriptionStatus::Active,
                'billing_cycle' => $cycle->value,
                'currency_code' => $price->currency_code,
                'amount' => MoneyMath::normalize($price->amount),
                'commission_rate_snapshot' => $plan->commission_rate,
                'plan_version' => $plan->version,
                'current_period_start' => $now,
                'current_period_end' => $periodEnd,
                'auto_renew' => false,
                'cancel_at_period_end' => false,
            ]);

            $invoice = SellerSubscriptionInvoice::query()->create([
                'uuid' => (string) Str::uuid(),
                'number' => 'SUB-'.Str::upper(Str::random(12)),
                'seller_plan_subscription_id' => $subscription->getKey(),
                'user_id' => $lockedUser->getKey(),
                'currency_code' => $price->currency_code,
                'amount' => MoneyMath::normalize($price->amount),
                'tax_amount' => '0',
                'status' => 'open',
                'period_start' => $now,
                'period_end' => $periodEnd,
                'due_at' => $now,
            ]);
            $revenueAccount = $this->ledger->systemAccount(
                WalletAccountType::PlatformFees,
                $price->currency_code,
            );

            try {
                $transaction = $this->ledger->post(
                    idempotencyKey: 'seller-subscription:'.$invoice->uuid,
                    kind: WalletEntryKind::Purchase,
                    currency: $price->currency_code,
                    gross: MoneyMath::normalize($price->amount),
                    fee: '0',
                    net: MoneyMath::normalize($price->amount),
                    user: $lockedUser,
                    reference: $invoice,
                    description: __('Seller plan :plan (:cycle)', [
                        'plan' => $plan->name,
                        'cycle' => $cycle->label(),
                    ]),
                    lines: [
                        [
                            'account_id' => (int) $availableAccount->getKey(),
                            'debit' => MoneyMath::normalize($price->amount),
                            'credit' => '0',
                            'memo' => __('Seller plan :plan', ['plan' => $plan->name]),
                        ],
                        [
                            'account_id' => (int) $revenueAccount->getKey(),
                            'debit' => '0',
                            'credit' => MoneyMath::normalize($price->amount),
                            'memo' => __('Seller plan revenue'),
                        ],
                    ],
                    metadata: [
                        'source' => 'business_onboarding',
                        'seller_plan_id' => $plan->getKey(),
                        'seller_plan_subscription_id' => $subscription->getKey(),
                        'invoice_uuid' => $invoice->uuid,
                    ],
                );
            } catch (InsufficientWalletBalanceException $exception) {
                throw BusinessPlanPaymentException::insufficientBalance();
            }

            $invoice->forceFill([
                'status' => 'paid',
                'wallet_transaction_id' => $transaction->getKey(),
                'paid_at' => $now,
            ])->save();

            SellerSubscriptionEvent::query()->create([
                'seller_plan_subscription_id' => $subscription->getKey(),
                'type' => SellerSubscriptionEventType::Activated,
                'from_status' => null,
                'to_status' => SellerPlanSubscriptionStatus::Active,
                'idempotency_key' => 'seller-subscription-activated:'.$subscription->uuid,
                'metadata' => ['invoice_uuid' => $invoice->uuid],
                'occurred_at' => $now,
            ]);

            $subscription->setRelation('plan', $plan);
            $subscription->setRelation('user', $lockedUser);
            $subscription->syncEntitlements();

            return $subscription;
        }, attempts: 3);
    }
}
