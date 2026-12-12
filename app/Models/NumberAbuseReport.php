<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NumberAbuseCategory;
use App\Enums\NumberAbuseReportStatus;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use InvalidArgumentException;

class NumberAbuseReport extends Model
{
    use HasReference;

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'open',
    ];

    protected static function referencePrefix(): string
    {
        return 'NAR';
    }

    protected function casts(): array
    {
        return [
            'category' => NumberAbuseCategory::class,
            'status' => NumberAbuseReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function reportedBy(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activation(): BelongsTo
    {
        return $this->belongsTo(NumberActivation::class, 'number_activation_id');
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(NumberRental::class, 'number_rental_id');
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by_admin_id');
    }

    public function resolve(NumberAbuseReportStatus $status, string $resolution, int $adminId): bool
    {
        if (! in_array($status, [NumberAbuseReportStatus::ActionTaken, NumberAbuseReportStatus::Dismissed], true)) {
            throw new InvalidArgumentException('An abuse report can only be resolved as action taken or dismissed.');
        }

        if (trim($resolution) === '') {
            throw new InvalidArgumentException('A resolution description is required.');
        }

        return $this->forceFill([
            'status' => $status,
            'resolution' => trim($resolution),
            'resolved_at' => now(),
            'resolved_by_admin_id' => $adminId,
        ])->save();
    }
}
