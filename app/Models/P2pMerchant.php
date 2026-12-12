<?php

namespace App\Models;

use App\Enums\P2pMerchantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class P2pMerchant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => P2pMerchantStatus::class,
            'terms_accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_count' => 'integer',
            'cancelled_count' => 'integer',
            'disputes_lost' => 'integer',
            'positive_count' => 'integer',
            'negative_count' => 'integer',
            'release_seconds_total' => 'integer',
            'release_samples' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    /** @return HasMany<P2pAd, $this> */
    public function ads(): HasMany
    {
        return $this->hasMany(P2pAd::class, 'user_id', 'user_id');
    }

    public function completionRate(): ?int
    {
        $total = $this->completed_count + $this->cancelled_count;

        return $total > 0 ? (int) floor(($this->completed_count * 100) / $total) : null;
    }

    public function positiveRate(): ?int
    {
        $total = $this->positive_count + $this->negative_count;

        return $total > 0 ? (int) floor(($this->positive_count * 100) / $total) : null;
    }

    public function averageReleaseMinutes(): ?int
    {
        return $this->release_samples > 0
            ? max(1, (int) round($this->release_seconds_total / $this->release_samples / 60))
            : null;
    }
}
