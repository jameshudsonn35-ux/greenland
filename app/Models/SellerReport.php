<?php

namespace App\Models;

use App\Enums\SellerReportContext;
use App\Enums\SellerReportReason;
use App\Enums\SellerReportStatus;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerReport extends Model
{
    use HasReference;

    protected $guarded = [
        'id',
        'reference',
        'status',
        'resolution_notes',
        'resolved_by_admin_id',
        'resolved_at',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    protected static function referencePrefix(): string
    {
        return 'SLR';
    }

    protected function casts(): array
    {
        return [
            'context' => SellerReportContext::class,
            'reason' => SellerReportReason::class,
            'status' => SellerReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by_admin_id');
    }
}
