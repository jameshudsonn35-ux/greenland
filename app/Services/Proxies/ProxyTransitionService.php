<?php

namespace App\Services\Proxies;

use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyOrderStatus;
use App\Enums\ProxyRefundState;
use App\Exceptions\InvalidProxyTransitionException;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderEvent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place that changes a proxy order's status.
 * Locks the row, validates the transition, updates, and writes an append-only event in one transaction.
 *
 * Context keys (all optional):
 *  - source: ProxyEventSource
 *  - actor_type / actor_id, reason_code, provider_raw_status
 *  - metadata: redacted array (never credentials)
 *  - event_type: ProxyEventType to override the default
 *  - only_from: list<ProxyOrderStatus>; if the order is no longer in one of these, nothing happens
 *  - attributes: whitelisted extra columns set together with the status change
 *
 * Money (refunds, charges, ledger) is handled by separate services reacting to these changes.
 */
final class ProxyTransitionService
{
    private const ALLOWED_ATTRIBUTES = [
        'provider_order_ref', 'provider_user_ref', 'provider_raw_status', 'failure_code', 'provider_order_attempt_id',
        'provider_cost', 'provider_cost_currency', 'expires_at', 'starts_at', 'provisioned_at', 'suspended_at',
        'terminated_at', 'last_usage_sync_at', 'next_usage_sync_at', 'usage_sync_attempts', 'traffic_used_bytes',
        'risk_flag', 'delivery_state', 'credentials_delivered_at', 'refund_state',
    ];

    /** @param array<string, mixed> $context */
    public function transition(ProxyOrder $order, ProxyOrderStatus $to, array $context = []): ProxyOrder
    {
        return DB::transaction(function () use ($order, $to, $context): ProxyOrder {
            $locked = ProxyOrder::query()->lockForUpdate()->findOrFail($order->getKey());
            $from = $locked->status;

            if (isset($context['only_from']) && ! in_array($from, $context['only_from'], true)) {
                return $locked; // the order moved on since the caller looked: leave it alone
            }

            if ($from === $to) {
                return $locked; // replayed job or webhook
            }

            if (! $from->canTransitionTo($to)) {
                throw InvalidProxyTransitionException::forOrder($locked, $from->value, $to->value);
            }

            $extra = $this->whitelisted((array) ($context['attributes'] ?? []));

            if (array_key_exists('refund_state', $extra)) {
                $extra['refund_state'] = $this->refundState($locked, $extra['refund_state']);
            }

            if (isset($context['provider_raw_status'])) {
                $extra['provider_raw_status'] = $context['provider_raw_status'];
            }

            $locked->forceFill(['status' => $to, ...$this->timestamps($locked, $from, $to), ...$extra])->save();

            ProxyOrderEvent::record($locked, $context['event_type'] ?? $this->eventType($from, $to), [
                'from_status' => $from->value,
                'to_status' => $to->value,
                'source' => $context['source'] ?? ProxyEventSource::System,
                'actor_type' => $context['actor_type'] ?? null,
                'actor_id' => $context['actor_id'] ?? null,
                'provider_raw_status' => $context['provider_raw_status'] ?? null,
                'reason_code' => $context['reason_code'] ?? null,
                'metadata' => $context['metadata'] ?? null,
            ]);

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function whitelisted(array $attributes): array
    {
        $unknown = array_diff(array_keys($attributes), self::ALLOWED_ATTRIBUTES);

        if ($unknown !== []) {
            throw new InvalidArgumentException('Attributes not allowed in a transition: '.implode(', ', $unknown));
        }

        return $attributes;
    }

    private function refundState(ProxyOrder $order, mixed $value): ProxyRefundState
    {
        $new = $value instanceof ProxyRefundState ? $value : ProxyRefundState::from((string) $value);

        if ($order->refund_state !== $new && ! $order->refund_state->canTransitionTo($new)) {
            throw new InvalidArgumentException("Invalid refund state change: {$order->refund_state->value} -> {$new->value}.");
        }

        return $new;
    }

    /** @return array<string, mixed> */
    private function timestamps(ProxyOrder $order, ProxyOrderStatus $from, ProxyOrderStatus $to): array
    {
        $now = now();

        return match ($to) {
            ProxyOrderStatus::Provisioning => ['requested_at' => $order->requested_at ?? $now],
            ProxyOrderStatus::Active => [
                'provisioned_at' => $order->provisioned_at ?? $now,
                'starts_at' => $order->starts_at ?? $now,
                'suspended_at' => $from === ProxyOrderStatus::Suspended ? null : $order->suspended_at,
            ],
            ProxyOrderStatus::Suspended => ['suspended_at' => $now],
            ProxyOrderStatus::Expired, ProxyOrderStatus::Cancelled => ['terminated_at' => $now],
            default => [],
        };
    }

    private function eventType(ProxyOrderStatus $from, ProxyOrderStatus $to): ProxyEventType
    {
        return match (true) {
            $to === ProxyOrderStatus::Active && in_array($from, [ProxyOrderStatus::Suspended, ProxyOrderStatus::QuotaExhausted], true) => ProxyEventType::Resumed,
            $to === ProxyOrderStatus::Active => ProxyEventType::Provisioned,
            $to === ProxyOrderStatus::Suspended => ProxyEventType::Suspended,
            in_array($to, [ProxyOrderStatus::Expired, ProxyOrderStatus::Cancelled], true) => ProxyEventType::Terminated,
            $to === ProxyOrderStatus::NeedsReview => ProxyEventType::ReviewFlagged,
            default => ProxyEventType::StatusChanged,
        };
    }
}