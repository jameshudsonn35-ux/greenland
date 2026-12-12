<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeDecision extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'refund_amount' => 'decimal:8',
            'release_amount' => 'decimal:8',
            'released_asset_amount' => 'decimal:18',
        ];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(OrderDispute::class, 'order_dispute_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function secondApprover(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'second_approver_id');
    }
}
