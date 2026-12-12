<?php

namespace App\Models;

use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property KycVerificationStatus $status
 * @property KycSubjectType $subject_type
 * @property Carbon|null $expires_at
 */
class KycVerification extends Model
{
    protected $guarded = ['id'];

    protected $hidden = [
        'session_url',
        'session_token',
        'decision_reasons',
        'review_note',
        'ip_address',
        'provider_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => KycVerificationStatus::class,
            'subject_type' => KycSubjectType::class,
            'decision_reasons' => 'array',
            'session_token' => 'encrypted',
            'provider_payload' => 'encrypted:array',
            'risk_score' => 'integer',
            'session_expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
            'retention_until' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === KycVerificationStatus::Approved
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<KycLevel, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(KycLevel::class, 'kyc_level_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    /** @return BelongsTo<Provider, $this> */
    public function providerRecord(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<ProviderWebhookEvent, $this> */
    public function webhookEvent(): BelongsTo
    {
        return $this->belongsTo(ProviderWebhookEvent::class, 'webhook_event_id');
    }

    /** @return HasMany<KycDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(KycDocument::class);
    }

    /** @return HasMany<KycManualReview, $this> */
    public function manualReviews(): HasMany
    {
        return $this->hasMany(KycManualReview::class);
    }
}
