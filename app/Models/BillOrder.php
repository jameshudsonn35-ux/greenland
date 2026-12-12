<?php

namespace App\Models;

use App\Enums\BillOrderStatus;
use App\Enums\BillPaymentType;
use App\Enums\BillRefundStatus;
use App\Events\BillPayments\BillOrderStatusChanged;
use App\Models\Concerns\HasReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * @property BillOrderStatus $status
 * @property BillRefundStatus $refund_status
 * @property BillPaymentType $service
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $next_check_at
 * @property CarbonImmutable|null $completed_at
 * @property array<string, mixed>|null $meta
 */
class BillOrder extends Model
{
    use HasReference;

    protected $attributes = [
        'status' => 'pending',
        'fee_amount' => 0,
        'markup_percent' => 0,
    ];

    protected $guarded = ['id'];

    protected $hidden = ['customer_data', 'customer_hash', 'fulfillment_data'];

    protected static function referencePrefix(): string
    {
        return 'BIL';
    }

    protected function casts(): array
    {
        return [
            'customer_data' => 'encrypted:array',
            'customer_data_masked' => 'array',
            'service' => BillPaymentType::class,
            'status' => BillOrderStatus::class,
            'refund_status' => BillRefundStatus::class,
            'amount' => 'decimal:8',
            'fee_amount' => 'decimal:8',
            'quoted_price' => 'decimal:8',
            'provider_cost' => 'decimal:8',
            'markup_percent' => 'decimal:2',
            'fx_rate' => 'decimal:12',
            'fulfillment_data' => 'encrypted:array',
            'meta' => 'array',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'next_check_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @param Builder<BillOrder> $query
     * @return Builder<BillOrder>
     */
    public function scopeDueForChecking(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [BillOrderStatus::Processing->value, BillOrderStatus::Reconciling->value, BillOrderStatus::Unknown->value])
            ->where(fn (Builder $due): Builder => $due->whereNull('next_check_at')->orWhere('next_check_at', '<=', now()));
    }

    public function transitionTo(BillOrderStatus $to, ?string $note = null): self
    {
        if (! $this->exists) {
            throw new LogicException('A bill order must be persisted before its status can change.');
        }

        return DB::transaction(function () use ($to, $note): self {
            $order = self::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Illegal bill order transition {$from->value} to {$to->value}.");
            }

            $meta = $order->meta ?? [];
            $meta['timeline'][] = [
                'status' => $to->value,
                'note' => $note,
                'at' => now()->toIso8601String(),
            ];

            $attributes = ['status' => $to, 'meta' => $meta];

            if ($to === BillOrderStatus::Processing && $order->submitted_at === null) {
                $attributes['submitted_at'] = now();
            }

            if (in_array($to, [BillOrderStatus::Completed, BillOrderStatus::Failed, BillOrderStatus::Reversed], true)) {
                $attributes['completed_at'] = now();
                $attributes['next_check_at'] = null;
            }

            $order->forceFill($attributes)->save();

            DB::afterCommit(fn () => event(new BillOrderStatusChanged($order, $from, $to)));

            return $order;
        }, attempts: 3);
    }

    public function setMeta(string $key, mixed $value): static
    {
        $meta = $this->meta ?? [];
        $meta[$key] = $value;
        $this->meta = $meta;

        return $this;
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<BillProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(BillProduct::class, 'bill_product_id');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<ProviderOrderAttempt, $this> */
    public function providerOrderAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class);
    }
}
