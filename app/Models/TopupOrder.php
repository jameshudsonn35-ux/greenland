<?php

namespace App\Models;

use App\Enums\TopupOrderStatus;
use App\Enums\TopupProductType;
use App\Events\Topups\TopupStatusChanged;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;

class TopupOrder extends Model
{
    use HasReference;

    protected $attributes = [
        'status' => 'pending',
        'markup_percent' => 0,
    ];

    protected $guarded = ['id'];

    protected $hidden = ['recipient', 'recipient_hash'];

    protected static function referencePrefix(): string
    {
        return 'TOP';
    }

    protected function casts(): array
    {
        return [
            'recipient' => 'encrypted',
            'status' => TopupOrderStatus::class,
            'type' => TopupProductType::class,
            'quoted_price' => 'decimal:8',
            'receive_amount' => 'decimal:8',
            'provider_cost' => 'decimal:8',
            'markup_percent' => 'decimal:2',
            'fx_rate' => 'decimal:12',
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

    public function scopeDueForChecking(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [TopupOrderStatus::Processing->value, TopupOrderStatus::Reconciling->value])
            ->where(function (Builder $query): void {
                $query->whereNull('next_check_at')->orWhere('next_check_at', '<=', now());
            });
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function transitionTo(TopupOrderStatus $to, ?string $note = null): self
    {
        if (! $this->exists) {
            throw new LogicException('A top-up order must be persisted before its status can change.');
        }

        return DB::transaction(function () use ($to, $note): self {
            $order = self::query()->lockForUpdate()->findOrFail($this->getKey());
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Illegal top-up transition {$from->value} to {$to->value}.");
            }

            $meta = $order->meta ?? [];
            $meta['timeline'][] = [
                'status' => $to->value,
                'note' => $note,
                'at' => now()->toIso8601String(),
            ];

            $attributes = ['status' => $to, 'meta' => $meta];

            if ($to === TopupOrderStatus::Processing && $order->submitted_at === null) {
                $attributes['submitted_at'] = now();
            }

            if ($to === TopupOrderStatus::Completed || $to === TopupOrderStatus::Failed) {
                $attributes['completed_at'] = now();
                $attributes['next_check_at'] = null;
            }

            $order->forceFill($attributes)->save();

            DB::afterCommit(fn () => event(new TopupStatusChanged($order, $from, $to)));

            return $order;
        });
    }

    public function setMeta(string $key, mixed $value): static
    {
        $meta = $this->meta ?? [];
        $meta[$key] = $value;
        $this->meta = $meta;

        return $this;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(TopupProduct::class, 'topup_product_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TopupOperator::class, 'topup_operator_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function providerOrderAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class);
    }

    public function fxQuote(): BelongsTo
    {
        return $this->belongsTo(FxQuote::class);
    }
}
