<?php

namespace App\Livewire\Business;

use App\Enums\SellerPlanSubscriptionStatus;
use App\Models\SellerEntitlement;
use App\Models\SellerPlanFeature;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Seller plan'])]
final class Plan extends Component
{
    use WithPagination;

    public function render(): View
    {
        $seller = auth()->user();

        abort_unless($seller instanceof User, 403);

        $subscription = $seller->activeSellerSubscription();

        abort_unless(
            $subscription instanceof SellerPlanSubscription && $seller->sellerProfile()->exists(),
            403,
        );

        $subscription->loadMissing(['plan.features']);

        $entitlements = SellerEntitlement::query()
            ->whereBelongsTo($seller)
            ->where('seller_plan_subscription_id', $subscription->getKey())
            ->get()
            ->keyBy('feature_key')
            ->all();

        $features = $subscription->plan?->features
            ?->map(function (SellerPlanFeature $feature) use ($entitlements): array {
                $entitlement = $entitlements[$feature->feature_key] ?? null;

                if ($entitlement instanceof SellerEntitlement) {
                    $boolValue = (bool) $entitlement->getAttribute('bool_value');
                    $rawLimitValue = $entitlement->getAttribute('limit_value');
                    $limitValue = $rawLimitValue === null ? null : (int) $rawLimitValue;
                    $isUnlimited = (bool) $entitlement->getAttribute('is_unlimited');
                } else {
                    $boolValue = $feature->bool_value;
                    $limitValue = $feature->limit_value;
                    $isUnlimited = $feature->is_unlimited;
                }

                return [
                    'key' => $feature->getKey(),
                    'label' => $feature->label,
                    'value_type' => $feature->value_type,
                    'bool_value' => $boolValue,
                    'limit_value' => $limitValue,
                    'is_unlimited' => $isUnlimited,
                    'text_value' => $feature->text_value,
                ];
            }) ?? collect();

        [$statusLabel, $statusClasses] = match ($subscription->status) {
            SellerPlanSubscriptionStatus::Active => [
                __('Active'),
                'bg-success-soft text-success-ink',
            ],
            SellerPlanSubscriptionStatus::Trialing => [
                __('Trial'),
                'bg-info-soft text-info-ink',
            ],
            SellerPlanSubscriptionStatus::Grace => [
                __('Grace period'),
                'bg-warning-soft text-warning-ink',
            ],
            default => [
                __('Inactive'),
                'bg-surface-2 text-muted',
            ],
        };

        $periodEnd = match ($subscription->status) {
            SellerPlanSubscriptionStatus::Trialing => $subscription->trial_ends_at
                ?? $subscription->current_period_end,
            SellerPlanSubscriptionStatus::Grace => $subscription->grace_ends_at
                ?? $subscription->current_period_end,
            default => $subscription->current_period_end
                ?? $subscription->grace_ends_at
                ?? $subscription->trial_ends_at,
        };

        $periodEndLabel = match (true) {
            $subscription->status === SellerPlanSubscriptionStatus::Trialing => __('Trial ends'),
            $subscription->status === SellerPlanSubscriptionStatus::Grace => __('Grace period ends'),
            $subscription->cancel_at_period_end => __('Access ends'),
            $subscription->auto_renew => __('Next renewal'),
            default => __('Plan access through'),
        };

        $billingSummary = match (true) {
            $subscription->status === SellerPlanSubscriptionStatus::Trialing => __('Your trial is active until the date shown.'),
            $subscription->status === SellerPlanSubscriptionStatus::Grace => __('Your subscription is in its grace period, and access continues until the grace period ends.'),
            $subscription->cancel_at_period_end => __('Your plan is set to end at the close of this billing period.'),
            $subscription->auto_renew => __('Automatic renewal is enabled for this subscription.'),
            default => __('Auto-renewal is off. Your plan remains active through the current billing period.'),
        };

        $invoices = $subscription->invoices()
            ->latest('created_at')
            ->latest('id')
            ->paginate(8);

        return view('livewire.business.plan', [
            'subscription' => $subscription,
            'features' => $features,
            'invoices' => $invoices,
            'statusLabel' => $statusLabel,
            'statusClasses' => $statusClasses,
            'periodEnd' => $periodEnd,
            'periodEndLabel' => $periodEndLabel,
            'billingSummary' => $billingSummary,
        ]);
    }
}
