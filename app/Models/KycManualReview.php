<?php

namespace App\Models;

use App\Enums\KycManualReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycManualReview extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['review_note', 'decision_reasons'];

    protected function casts(): array
    {
        return [
            'status' => KycManualReviewStatus::class,
            'decision_reasons' => 'array',
            'assigned_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<KycVerification, $this> */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(KycVerification::class, 'kyc_verification_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    /** @return BelongsTo<Admin, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
