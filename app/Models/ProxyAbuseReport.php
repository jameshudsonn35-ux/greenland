<?php

namespace App\Models;

use App\Enums\ProxyAbuseCategory;
use App\Enums\ProxyAbuseReportStatus;
use App\Enums\ProxyAbuseReporterType;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class ProxyAbuseReport extends Model
{
    use HasReference;

    protected $fillable = [
        'proxy_order_id',
        'user_id',
        'reported_by_type',
        'reported_by_id',
        'provider_complaint_ref',
        'category',
        'notes',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    protected static function referencePrefix(): string
    {
        return 'PAB';
    }

    protected function casts(): array
    {
        return [
            'category' => ProxyAbuseCategory::class,
            'status' => ProxyAbuseReportStatus::class,
            'reported_by_type' => ProxyAbuseReporterType::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function resolve(ProxyAbuseReportStatus $status, Admin $admin, ?string $notes = null): void
    {
        if (! in_array($status, [ProxyAbuseReportStatus::ActionTaken, ProxyAbuseReportStatus::Dismissed], true)) {
            throw new InvalidArgumentException('A report can only be resolved as action taken or dismissed.');
        }

        $this->forceFill([
            'status' => $status,
            'resolved_by_admin_id' => $admin->getKey(),
            'resolved_at' => now(),
            'resolution_notes' => $notes,
        ])->save();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProxyOrder::class, 'proxy_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by_admin_id');
    }
}
